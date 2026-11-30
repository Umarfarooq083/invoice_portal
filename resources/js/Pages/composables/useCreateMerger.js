import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';

function generateTrackingCode() {
    return Math.random().toString(36).substring(2, 12).toUpperCase();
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
        merge_to_details: [
            {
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
            }
        ],

        // --- Client Details ---
        box_no: props.box_no,
        tracking_code: generateTrackingCode(),
        dealer_id: '',
        dealer_phone: '',
        submitter_cnic: '',
    });

    const isFetching = ref(false);
    const isFetchingMergeTo = ref({});

    // Computed properties to handle visibility based on block selection
    const selectedBlockName = computed(() => {
        if (!form.society_id) return '';
        const block = props.blocks.find(b => b.id === form.society_id);
        return block ? block.name : '';
    });

    const showOneExtraDropdown = computed(() => {
        return selectedBlockName.value === 'Awami Greens';
    });

    const showTwoExtraDropdowns = computed(() => {
        return selectedBlockName.value === 'Blue World NAC-06' || selectedBlockName.value === 'Down Town' || selectedBlockName.value === 'Blue World Convenience Mall';
    });

    const fileTypeOptions = computed(() => {
        if (selectedBlockName.value === 'Awami Greens') {
            return [
                { value: '1', label: 'By-name' },
                { value: '2', label: 'Open' },
                { value: '3', label: 'Form' }
            ];
        } else if (selectedBlockName.value === 'Down Town') {
            return [
                { value: '4', label: 'Open' }
            ];
        } else if (selectedBlockName.value === 'Blue World NAC-06') {
            return [
                { value: '5', label: 'Open' }
            ];
        } else if (selectedBlockName.value === 'Blue World Convenience Mall') {
            return [
                { value: '6', label: 'Open' }
            ];
        }
        return [];
    });

    const mergingTypeOptions = computed(() => {
        if (selectedBlockName.value === 'Blue World NAC-06') {
            return [
                { value: '1', label: 'Commercial' }
            ];
        } else if (selectedBlockName.value === 'Down Town') {
            return [
                { value: '1', label: 'Open Awami Greens' },
                { value: '2', label: 'Sector A' },
                { value: '3', label: 'DT Open Form Merging' }
            ];
        } else if (selectedBlockName.value === 'Blue World Convenience Mall') {
            return [
                { value: '4', label: 'Commercial' }
            ];
        }

        return [];
    });

    const usesBalanceMode = computed(() => {
        return form.sub_option_2 == 1
            || form.sub_option_2 == 2
            || form.sub_option_2 == 3
            || (selectedBlockName.value === 'Blue World Convenience Mall' && form.sub_option_1 == 6 && form.sub_option_2 == 4);
    });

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
        form.merge_to_details = [
            {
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
            }
        ];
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

    const parseMarla = (sizeStr) => {
        if (!sizeStr) return 0;
        let str = String(sizeStr).toLowerCase().trim();
        let num = parseFloat(str);
        if (isNaN(num)) return 0;
        if (str.includes('kanal')) {
            return num * 20;
        }
        return num;
    };

    const fetchFromAppData = () => {
        if (!form.registration_no || !form.society_id) {
            alert("Please select Block and enter App No");
            return;
        }
        if ((showOneExtraDropdown.value || showTwoExtraDropdowns.value) && !form.sub_option_1) {
            alert("Please select File Type");
            return;
        }

        // Clear previous Merge To details whenever the main App data is re-fetched
        form.merge_to_details = [
            {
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
            }
        ];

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
                    if (data.reg_no) form.from_app_no = data.reg_no;
                    if (data.security_code) form.from_security_code = data.security_code;

                    if (form.sub_option_2 == 1 || form.sub_option_2 == 2 || form.sub_option_2 == 3) {
                        if (data.plot_size_title) form.from_size = data.plot_size_title;
                        if (data.plot_price) form.payment_plan_plot_price = data.plot_price;
                        if (data.down_payment) {
                            form.payment_plan_down_payment = data.down_payment;
                            form.ledger_down_payment = data.down_payment;

                            if (form.sub_option_2 == 1 || form.sub_option_2 == 3) {
                                let dp = parseFloat(data.down_payment);
                                if (dp === 1400000) form.balance = 4000000;
                                else if (dp === 1600000) form.balance = 4500000;
                                else if (dp === 1800000) form.balance = 7000000;
                                else if (dp === 2000000) form.balance = 9000000;
                                else form.balance = 0;
                            } else if (selectedBlockName.value === 'Down Town' && form.sub_option_2 == 2) {
                                let fromSizeNum = parseMarla(data.plot_size_title || data.marla_display_size || '');
                                if (fromSizeNum === 5) {
                                    form.balance = 1100000;
                                } else if (fromSizeNum === 10) {
                                    form.balance = 2000000;
                                } else if (fromSizeNum === 20) {
                                    form.balance = 3300000;
                                } else {
                                    form.balance = 0;
                                }
                            }
                        }
                        if (data.plot_price) form.ledger_plot_price = data.plot_price;
                    }
                    else {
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

                    if (selectedBlockName.value === 'Blue World Convenience Mall' && form.sub_option_1 == 6 && form.sub_option_2 == 4) {
                        const sizeVal = parseFloat(data.size ?? data.marla_display_size) || 0;
                        const bType = String(data.builder_type || '').trim().toLowerCase();
                        if (bType === 'shop' || bType === 'shops') {
                            form.balance = sizeVal * 11000.0;
                        } else if (bType === 'apartment' || bType === 'apartments') {
                            form.balance = sizeVal * 3000.0;
                        } else {
                            form.balance = 0;
                        }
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

        // Check for duplicates
        const mergeToVal = detail.merge_to.trim().toLowerCase();
        const isDuplicate = form.merge_to_details.some((item, i) =>
            i !== index && item.merge_to.trim().toLowerCase() === mergeToVal
        );

        /**
         * Discription: Uncomment 
         * This code when you want 
         * To remove duplication 
         * In mergeTo api call 
         * Author: Umar Farooq
         * Date:09/11/2026
        **/

        // if (isDuplicate) {
        //     alert("This registration number is already added in another section.");
        //     detail.merge_to = '';
        //     return;
        // }

        // Store old ledger amount before fetching new data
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

                    const fromSizeStr = form.from_size || '';
                    const toSizeStr = data.marla_display_size || data.plot_size_title || '';

                    const fromSizeNum = parseMarla(fromSizeStr);
                    const toSizeNum = parseMarla(toSizeStr);

                    if (fromSizeNum > 0 && toSizeNum > 0 && toSizeNum > fromSizeNum) {
                        alert(`Merge To size (${toSizeStr}) cannot be greater than From size (${fromSizeStr}).`);
                        detail.merge_to = '';
                        return;
                    }

                    if (data.reg_no) detail.merge_to_no = data.reg_no;
                    if (data.security_code) detail.to_security_code = data.security_code;
                    if (data.marla_display_size || data.plot_size_title) {
                        detail.to_size = data.marla_display_size || data.plot_size_title;
                        if (toSizeNum > 0 && form.society_id == 14) {
                            detail.merging_fee = toSizeNum * 1000;
                        }
                    }
                    if (data.plot_type_title) detail.merge_app_type = data.plot_type_title;

                    let plot_price_val = data.payment_plan_plot_price_gen || data.plot_price;
                    if (plot_price_val) detail.to_payment_plan_plot_price = plot_price_val;

                    if (data.payment_plan_id) detail.to_payment_plan_live_id = data.payment_plan_id;

                    let down_payment_val = data.payment_plan_down_payment_gen || data.down_payment;
                    if (down_payment_val) {
                        detail.to_payment_plan_down_payment = down_payment_val;
                        detail.ledger_amount = down_payment_val - (detail.merging_fee || 0);
                    }

                    if (form.sub_option_2 == 1 || form.sub_option_2 == 2 || form.sub_option_2 == 3 || (selectedBlockName.value === 'Blue World Convenience Mall' && form.sub_option_1 == 6 && form.sub_option_2 == 4)) {
                        let dp_gen = String(data.payment_plan_down_payment_gen || data.down_payment || '');
                        let p_size = String(data.plot_size_title || data.marla_display_size || '').replace(/\s/g, '').toLowerCase();

                        if (dp_gen === '147000' && p_size === '100sq.yards') {
                            detail.ledger_amount = 70000;
                            detail.merging_fee = 77000;
                        } else if (dp_gen === '210000' && p_size === '150sq.yards') {
                            detail.ledger_amount = 100000;
                            detail.merging_fee = 110000;
                        }

                        if (selectedBlockName.value === 'Down Town' && form.sub_option_2 == 3) {
                            if (dp_gen === '1400000' && p_size === '5marla') {
                                detail.ledger_amount = 1300000;
                                detail.merging_fee = 100000;
                            } else if (dp_gen === '1600000' && p_size === '5marla') {
                                detail.ledger_amount = 1500000;
                                detail.merging_fee = 100000;
                            } else if (dp_gen === '1800000' && p_size === '8marla') {
                                detail.ledger_amount = 1640000;
                                detail.merging_fee = 160000;
                            } else if (dp_gen === '2000000' && p_size === '10marla') {
                                detail.ledger_amount = 1800000;
                                detail.merging_fee = 200000;
                            } else {
                                alert('Not Allowed!');
                                detail.merge_to = '';
                                return;
                            }
                        }
                    }

                    if (usesBalanceMode.value) {
                        const availableBalance = (Number(form.balance) || 0) + oldLedgerAmount;
                        const nextBalance = availableBalance - (Number(detail.ledger_amount) || 0);

                        if (nextBalance < 0) {
                            alert('Insufficient balance! Balance cannot be less than 0.');
                            form.balance = availableBalance;
                            form.merge_to_details[index] = {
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
        let maxAllowed = 0;

        if (selectedBlockName.value === 'Blue World Convenience Mall' && form.sub_option_1 == 6 && form.sub_option_2 == 4) {
            maxAllowed = 0;
        } else if (selectedBlockName.value === 'Down Town' && form.sub_option_2 == 3) {
            maxAllowed = 1;
        } else {
            if (fromSizeNum === 5) {
                maxAllowed = 2;
            } else if (fromSizeNum === 10) {
                maxAllowed = 4;
            } else if (fromSizeNum === 20) {
                maxAllowed = 6;
            }
        }

        if (maxAllowed > 0 && form.merge_to_details.length >= maxAllowed) {
            if (selectedBlockName.value === 'Down Town' && form.sub_option_2 == 3) {
                alert(`You can only merge a maximum of 1 file for DT Open Form Merging.`);
            } else {
                alert(`You can only merge a maximum of ${maxAllowed} files for a ${form.from_size} plot.`);
            }
            return;
        }

        form.merge_to_details.push({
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
        });
    };

    const removeMergeToDetail = (index) => {
        const detailToRemove = form.merge_to_details[index];
        if (detailToRemove.ledger_amount) {
            form.balance = (Number(form.balance) || 0) + Number(detailToRemove.ledger_amount);
        }

        if (form.merge_to_details.length > 1) {
            form.merge_to_details.splice(index, 1);
        } else {
            // Clear the first row if it's the only one left
            form.merge_to_details[0] = {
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
