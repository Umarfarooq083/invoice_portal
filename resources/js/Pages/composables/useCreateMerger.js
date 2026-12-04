import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';

function generateTrackingCode() {
    return Math.random().toString(36).substring(2, 12).toUpperCase();
}

function emptyMergeToRow() {
    return {
        merge_to: '',
        merge_to_no: '',
        to_security_code: '',
        to_size: '',
        merge_app_type: '',
        ledger_amount: '',
        merging_fee: '',
        to_payment_plan_plot_price: '',
        to_payment_plan_live_id: '',
        to_payment_plan_down_payment: '',
    };
}

function parseMarla(sizeStr) {
    if (!sizeStr) return 0;
    const str = String(sizeStr).toLowerCase().trim();
    const num = parseFloat(str);
    if (isNaN(num)) return 0;
    return str.includes('kanal') ? num * 20 : num;
}

function calculateInitialBalance(rule, data) {
    const cfg = rule?.balance_config;
    if (!cfg || !cfg.type) return 0;

    if (cfg.type === 'by_downpayment') {
        if (!data.down_payment) return 0;
        const dpKey = String(parseFloat(data.down_payment));
        return Number(cfg.map?.[dpKey] ?? 0);
    }

    if (cfg.type === 'by_marla') {
        const marlaKey = String(parseMarla(data.plot_size_title || data.marla_display_size || ''));
        return Number(cfg.map?.[marlaKey] ?? 0);
    }

    if (cfg.type === 'by_builder_type') {
        const sizeVal = parseFloat(data.size ?? data.marla_display_size) || 0;
        const bType = String(data.builder_type || '').trim().toLowerCase();
        const rate = Number(cfg.rates?.[bType] ?? 0);
        return sizeVal * rate;
    }

    return 0;
}

function calculateFeeAndLedger(rule, data, toSizeNum, downPaymentVal) {
    const feeCfg = rule?.fee_config;
    let mergingFee = 0;

    if (feeCfg?.type === 'per_marla' && toSizeNum > 0) {
        mergingFee = toSizeNum * Number(feeCfg.rate || 0);
    }

    let ledgerAmount = downPaymentVal ? (downPaymentVal - mergingFee) : '';

    if (feeCfg?.type === 'dp_size_overrides' && Array.isArray(feeCfg.overrides)) {
        const dpGen = String(data.payment_plan_down_payment_gen || data.down_payment || '');
        const pSize = String(data.plot_size_title || data.marla_display_size || '').replace(/\s/g, '').toLowerCase();

        const match = feeCfg.overrides.find((o) => {
            const dpMatch = String(o.dp) === dpGen || (dpGen !== '' && !isNaN(dpGen) && Number(o.dp) === Number(dpGen));
            const sizeMatch = String(o.size).replace(/\s/g, '').toLowerCase() === pSize;
            return dpMatch && sizeMatch;
        });

        if (match) {
            ledgerAmount = Number(match.ledger_amount);
            mergingFee = Number(match.merging_fee);
        } else if (feeCfg.strict) {
            return {
                allowed: false,
                message: feeCfg.strict_message || 'Not Allowed!',
            };
        }
    }

    return {
        allowed: true,
        mergingFee,
        ledgerAmount,
    };
}

function getMaxAllowedFiles(rule, fromSizeNum) {
    const cfg = rule?.max_files_config || {
        type: 'by_from_marla',
        map: { '5': 2, '10': 4, '20': 6 },
    };

    if (cfg.type === 'unlimited') {
        return { max: 0, message: null };
    }

    if (cfg.type === 'fixed') {
        return { max: Number(cfg.max || 0), message: cfg.message || null };
    }

    if (cfg.type === 'by_from_marla') {
        const max = Number(cfg.map?.[String(fromSizeNum)] ?? 0);
        return { max, message: cfg.message || null };
    }

    return { max: 0, message: null };
}

export function useCreateMerger(props) {
    const form = useForm({
        society_id: '',
        sub_option_1: '',
        sub_option_2: '',

        // --- App (From) ---
        balance: 0,
        registration_no: '',
        from_app_no: '',
        from_security_code: '',
        from_size: '',
        client_name: '',
        client_cnic: '',
        app_type: '',
        payment_plan_plot_price: 0,
        payment_plan_live_id: '',
        payment_plan_down_payment: 0,
        ledger_down_payment: 0,
        ledger_plot_price: 0,
        sum_payment: 0,
        received_downpayment: 0,
        sub_category: '',
        builder_type: '',

        // --- Merge To ---
        merge_to_details: [emptyMergeToRow()],

        // --- Client Details ---
        box_no: props.box_no,
        tracking_code: generateTrackingCode(),
        dealer_id: '',
        dealer_phone: '',
        submitter_cnic: '',
    });

    const isFetching = ref(false);
    const isFetchingMergeTo = ref({});
    const alreadyMergedCount = ref(0);

    const selectedBlock = computed(() => {
        if (!form.society_id) return null;
        return props.blocks.find(b => b.id === form.society_id) || null;
    });

    const selectedBlockName = computed(() => {
        return selectedBlock.value ? selectedBlock.value.name : '';
    });

    const blockRules = computed(() => {
        return selectedBlock.value?.merger_rules || [];
    });

    const fileTypeOptions = computed(() => {
        const seen = new Set();
        const options = [];
        for (const r of blockRules.value) {
            if (r.file_type !== null && r.file_type !== '' && !seen.has(String(r.file_type))) {
                seen.add(String(r.file_type));
                options.push({
                    value: String(r.file_type),
                    label: r.file_type_label || String(r.file_type),
                });
            }
        }
        return options;
    });

    const mergingTypeOptions = computed(() => {
        const seen = new Set();
        const options = [];
        for (const r of blockRules.value) {
            if (r.merging_type === null || r.merging_type === '') continue;
            if (r.file_type && form.sub_option_1 && String(r.file_type) !== String(form.sub_option_1)) continue;
            if (!seen.has(String(r.merging_type))) {
                seen.add(String(r.merging_type));
                options.push({
                    value: String(r.merging_type),
                    label: r.merging_type_label || String(r.merging_type),
                });
            }
        }
        return options;
    });

    const showOneExtraDropdown = computed(() => {
        return fileTypeOptions.value.length > 0 && mergingTypeOptions.value.length === 0;
    });

    const showTwoExtraDropdowns = computed(() => {
        return fileTypeOptions.value.length > 0 && mergingTypeOptions.value.length > 0;
    });

    const activeRule = computed(() => {
        const rules = blockRules.value;
        if (!rules.length) return null;

        const exactMatch = rules.find((r) => {
            const ftMatch = !r.file_type || String(r.file_type) === String(form.sub_option_1);
            const mtMatch = !r.merging_type || String(r.merging_type) === String(form.sub_option_2);
            return ftMatch && mtMatch;
        });

        if (exactMatch) return exactMatch;

        return rules.find(r => !r.file_type && !r.merging_type) || null;
    });

    const usesBalanceMode = computed(() => Boolean(activeRule.value?.uses_balance_mode));
    const showBuilderFields = computed(() => Boolean(activeRule.value?.show_builder_fields));

    const clearAppAndMergeDetails = () => {
        form.balance = 0;
        form.registration_no = '';
        form.from_app_no = '';
        form.from_security_code = '';
        form.from_size = '';
        form.client_name = '';
        form.client_cnic = '';
        form.app_type = '';
        form.payment_plan_plot_price = 0;
        form.payment_plan_live_id = '';
        form.payment_plan_down_payment = 0;
        form.ledger_down_payment = 0;
        form.ledger_plot_price = 0;
        form.sum_payment = 0;
        form.received_downpayment = 0;
        form.sub_category = '';
        form.builder_type = '';
        alreadyMergedCount.value = 0;
        form.merge_to_details = [emptyMergeToRow()];
    };

    watch(() => form.society_id, () => {
        form.sub_option_1 = '';
        form.sub_option_2 = '';
        clearAppAndMergeDetails();
        form.dealer_id = '';
        form.dealer_phone = '';
        form.submitter_cnic = '';
    });

    watch([() => form.sub_option_1, () => form.sub_option_2], () => {
        clearAppAndMergeDetails();
    });

    const fetchFromAppData = () => {
        if (!form.registration_no || !form.society_id) {
            alert("Please select Block and enter App No");
            return;
        }
        if ((showOneExtraDropdown.value || showTwoExtraDropdowns.value) && !form.sub_option_1) {
            alert("Please select File Type");
            return;
        }

        form.merge_to_details = [emptyMergeToRow()];

        isFetching.value = true;
        axios.get(route('mergers.fetch-main-app-data'), {
            params: {
                reg_no: form.registration_no,
                society_id: form.society_id,
                is_open: form.sub_option_1,
                merging_type: form.sub_option_2,
            }
        })
            .then(response => {
                isFetching.value = false;
                const data = response.data.data || response.data;

                if (data && (response.data.success !== false)) {
                    const rule = activeRule.value;

                    if (data.reg_no) form.from_app_no = data.reg_no;
                    if (data.security_code) form.from_security_code = data.security_code;

                    if (rule?.use_plot_title_fields) {
                        if (data.plot_size_title) form.from_size = data.plot_size_title;
                        if (data.plot_price) form.payment_plan_plot_price = data.plot_price;
                        if (data.down_payment) {
                            form.payment_plan_down_payment = data.down_payment;
                            form.ledger_down_payment = data.down_payment;
                        }
                        if (data.plot_price) form.ledger_plot_price = data.plot_price;
                    } else {
                        if (data.size || data.marla_display_size) form.from_size = data.size ?? data.marla_display_size;
                        if (data.payment_plan_plot_price) form.payment_plan_plot_price = data.payment_plan_plot_price;
                        if (data.payment_plan_down_payment) form.payment_plan_down_payment = data.payment_plan_down_payment;
                        if (data.legder_down_payment) form.ledger_down_payment = data.legder_down_payment;
                        if (data.legder_plot_price) form.ledger_plot_price = data.legder_plot_price;
                    }

                    if (data.member_name) form.client_name = data.member_name;
                    if (data.client_cnic) form.client_cnic = data.client_cnic;
                    if (data.plot_type_title) form.app_type = data.plot_type_title;
                    if (data.payment_plan_id) form.payment_plan_live_id = data.payment_plan_id;
                    if (data.sum_payment) form.sum_payment = data.sum_payment;
                    if (data.received_downpayment) form.received_downpayment = data.received_downpayment;
                    if (data.sub_category) form.sub_category = data.sub_category;
                    if (data.builder_type) form.builder_type = data.builder_type;

                    alreadyMergedCount.value = Number(response.data.already_merged_count ?? data.already_merged_count ?? 0);

                    if (rule?.balance_config) {
                        const initialBalance = calculateInitialBalance(rule, data);
                        const alreadyMerged = Number(response.data.already_merged_amount ?? data.already_merged_amount ?? 0);
                        form.balance = Math.max(0, initialBalance - alreadyMerged);
                    }

                    const fromSizeNum = parseMarla(form.from_size);
                    const { max: maxAllowed } = getMaxAllowedFiles(rule, fromSizeNum);
                    if (maxAllowed > 0 && alreadyMergedCount.value >= maxAllowed) {
                        alert(`Maximum file limit (${maxAllowed}) has already been reached for this App (${alreadyMergedCount.value} file(s) already merged).`);
                    }
                } else {
                    alert(response.data?.message || 'Data not found. Please check the Reg No.');
                }
            })
            .catch(error => {
                isFetching.value = false;
                console.error("Error fetching data:", error);
                alert("Failed to fetch data.");
            });
    };

    const fetchMergeToData = (index) => {
        const detail = form.merge_to_details[index];
        if (!detail.merge_to) return;

        const fromSizeNum = parseMarla(form.from_size);
        const { max: maxAllowed } = getMaxAllowedFiles(activeRule.value, fromSizeNum);
        if (maxAllowed > 0 && (alreadyMergedCount.value + index + 1) > maxAllowed) {
            alert(`Maximum file limit (${maxAllowed}) has already been reached for this App (${alreadyMergedCount.value} file(s) already merged).`);
            detail.merge_to = '';
            return;
        }

        /**
         * Discription: Uncomment 
         * This code when you want 
         * To remove duplication 
         * In mergeTo api call 
         * Author: Umar Farooq
         * Date:09/11/2026
        **/
        // const mergeToVal = detail.merge_to.trim().toLowerCase();
        // const isDuplicate = form.merge_to_details.some((item, i) =>
        //     i !== index && item.merge_to.trim().toLowerCase() === mergeToVal
        // );
        // if (isDuplicate) {
        //     alert("This registration number is already added in another section.");
        //     detail.merge_to = '';
        //     return;
        // }

        const oldLedgerAmount = detail.ledger_amount ? Number(detail.ledger_amount) : 0;

        isFetchingMergeTo.value[index] = true;

        axios.get(route('mergers.fetch-merge-to-data'), {
            params: {
                reg_no: detail.merge_to,
                society_id: form.society_id,
                is_open: form.sub_option_1,
                merging_type: form.sub_option_2,
            }
        })
            .then(response => {
                isFetchingMergeTo.value[index] = false;

                const data = response.data.data || response.data;
                if (data && response.data.success !== false) {
                    if (data.is_block !== undefined && String(data.is_block) !== "0") {
                        alert(data.block_comments || "This item is blocked and cannot be used for merging.");
                        detail.merge_to = '';
                        return;
                    }

                    const rule = activeRule.value;
                    const fromSizeStr = form.from_size || '';
                    const toSizeStr = data.marla_display_size || data.plot_size_title || '';

                    const fromSizeNum = parseMarla(fromSizeStr);
                    const toSizeNum = parseMarla(toSizeStr);

                    const checkToLteFrom = rule?.size_validation_config?.check_to_lte_from ?? true;
                    if (checkToLteFrom && fromSizeNum > 0 && toSizeNum > 0 && toSizeNum > fromSizeNum) {
                        alert(`Merge To size (${toSizeStr}) cannot be greater than From size (${fromSizeStr}).`);
                        detail.merge_to = '';
                        return;
                    }

                    const allowedToSizes = rule?.size_validation_config?.allowed_to_sizes;
                    if (Array.isArray(allowedToSizes) && allowedToSizes.length > 0 && toSizeNum > 0) {
                        const normalizedAllowed = allowedToSizes.map(s => Number(s));
                        if (!normalizedAllowed.includes(toSizeNum)) {
                            alert(`Merge To size (${toSizeStr}) is not allowed for this block.`);
                            detail.merge_to = '';
                            return;
                        }
                    }

                    if (data.reg_no) detail.merge_to_no = data.reg_no;
                    if (data.security_code) detail.to_security_code = data.security_code;
                    if (toSizeStr) detail.to_size = toSizeStr;
                    if (data.plot_type_title) detail.merge_app_type = data.plot_type_title;

                    const plotPriceVal = data.payment_plan_plot_price_gen || data.plot_price;
                    if (plotPriceVal) detail.to_payment_plan_plot_price = plotPriceVal;
                    if (data.payment_plan_id) detail.to_payment_plan_live_id = data.payment_plan_id;

                    const downPaymentVal = data.payment_plan_down_payment_gen || data.down_payment;
                    if (downPaymentVal) detail.to_payment_plan_down_payment = downPaymentVal;

                    const feeResult = calculateFeeAndLedger(rule, data, toSizeNum, downPaymentVal);
                    if (!feeResult.allowed) {
                        alert(feeResult.message);
                        detail.merge_to = '';
                        return;
                    }

                    if (feeResult.mergingFee > 0) {
                        detail.merging_fee = feeResult.mergingFee;
                    }
                    if (feeResult.ledgerAmount !== '') {
                        detail.ledger_amount = feeResult.ledgerAmount;
                    }

                    if (usesBalanceMode.value) {
                        const availableBalance = (Number(form.balance) || 0) + oldLedgerAmount;
                        const nextBalance = availableBalance - (Number(detail.ledger_amount) || 0);

                        if (nextBalance < 0) {
                            alert('Insufficient balance! Balance cannot be less than 0.');
                            form.balance = availableBalance;
                            form.merge_to_details[index] = emptyMergeToRow();
                            return;
                        }

                        form.balance = nextBalance;
                    } else {
                        if (oldLedgerAmount) {
                            form.balance = (Number(form.balance) || 0) + oldLedgerAmount;
                        }
                        if (detail.ledger_amount && form.balance !== undefined) {
                            form.balance = (Number(form.balance) || 0) - Number(detail.ledger_amount);
                        }
                    }
                } else {
                    alert(response.data?.message || 'Data not found. Please check the Reg No.');
                }
            })
            .catch(error => {
                isFetchingMergeTo.value[index] = false;
                console.error("Error fetching data:", error);
                alert("Failed to fetch data.");
            });
    };

    const onSearchFromKeydown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            fetchFromAppData();
        }
    };

    const onSearchToKeydown = (e, index) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            fetchMergeToData(index);
        }
    };

    const addMergeToDetail = () => {
        if (usesBalanceMode.value && (Number(form.balance) || 0) <= 0) {
            alert('Balance is 0. You cannot merge more files.');
            return;
        }

        const fromSizeNum = parseMarla(form.from_size);
        const { max: maxAllowed, message: customMessage } = getMaxAllowedFiles(activeRule.value, fromSizeNum);

        if (maxAllowed > 0 && (alreadyMergedCount.value + form.merge_to_details.length) >= maxAllowed) {
            if (alreadyMergedCount.value >= maxAllowed) {
                alert(`Maximum file limit (${maxAllowed}) has already been reached for this App (${alreadyMergedCount.value} file(s) already merged).`);
            } else if (alreadyMergedCount.value > 0) {
                const remaining = Math.max(0, maxAllowed - alreadyMergedCount.value);
                alert(`You can only merge ${remaining} more file(s). (${alreadyMergedCount.value} already merged out of maximum ${maxAllowed}).`);
            } else {
                alert(customMessage || `You can only merge a maximum of ${maxAllowed} files for a ${form.from_size} plot.`);
            }
            return;
        }

        form.merge_to_details.push(emptyMergeToRow());
    };

    const removeMergeToDetail = (index) => {
        const detailToRemove = form.merge_to_details[index];
        if (detailToRemove.ledger_amount) {
            form.balance = (Number(form.balance) || 0) + Number(detailToRemove.ledger_amount);
        }

        if (form.merge_to_details.length > 1) {
            form.merge_to_details.splice(index, 1);
        } else {
            form.merge_to_details[0] = emptyMergeToRow();
        }
    };

    const formatCnic = (e, field) => {
        var x = e.target.value.replace(/\D/g, '').match(/(\d{0,5})(\d{0,7})(\d{0,1})/);
        form[field] = !x[2] ? x[1] : x[1] + '-' + x[2] + (x[3] ? '-' + x[3] : '');
    };

    const submit = () => {
        form.post(route('mergers.store'), {
            preserveScroll: true,
        });
    };

    return {
        form,
        isFetching,
        isFetchingMergeTo,
        selectedBlockName,
        usesBalanceMode,
        showBuilderFields,
        showOneExtraDropdown,
        showTwoExtraDropdowns,
        fileTypeOptions,
        mergingTypeOptions,
        fetchFromAppData,
        onSearchFromKeydown,
        onSearchToKeydown,
        addMergeToDetail,
        removeMergeToDetail,
        formatCnic,
        submit
    };
}
