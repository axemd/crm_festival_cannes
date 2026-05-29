import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['type', 'recipient'];

    connect() {
        if (!this.hasTypeTarget || !this.hasRecipientTarget) return;

        this.allOptions = Array.from(this.recipientTarget.querySelectorAll('option'));

        this.filter();
    }

    filter() {
        const selectedType = this.typeTarget.value;
        const currentVal = this.recipientTarget.value;
        const recipientSelect = this.recipientTarget;

        recipientSelect.innerHTML = '';

        let firstValidOption = null;
        let currentValueStillValid = false;

        this.allOptions.forEach(option => {
            const roleAttr = option.getAttribute('data-role') || '';
            const roles = roleAttr.split(' ');

            let isValid = false;

            if (option.value === "") {
                isValid = true;
            } else {
                if (selectedType === 'vip') {

                    if (roles.includes('vip') || roles.includes('staff')) {
                        isValid = true;
                    }
                } else if (selectedType === 'hebergeur') {

                    if (roles.includes('hebergeur') || roles.includes('staff')) {
                        isValid = true;
                    }
                }
            }

            if (isValid) {
                recipientSelect.appendChild(option);
                if (!firstValidOption && option.value !== "") firstValidOption = option;
                if (option.value === currentVal) currentValueStillValid = true;
            }
        });

        if (currentValueStillValid) {
            recipientSelect.value = currentVal;
        } else {
            recipientSelect.value = "";
        }
    }
}
