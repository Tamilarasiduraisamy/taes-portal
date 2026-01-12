// Function to initialize phone input field
function initializePhoneInput(phoneInputField) {
    var iti = window.intlTelInput(phoneInputField, {
        utilsScript: 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/utils.js',
        separateDialCode: true,
        initialCountry: 'auto',
        preferredCountries: ['us'],
        nationalMode: false,
        formatOnDisplay: true,
        autoPlaceholder: 'aggressive',
        geoIpLookup: function(callback) {
            fetch('https://ipapi.co/json')
                .then(res => res.json())
                .then(data => callback(data.country_code))
                .catch(() => callback('us'));
        }
    });

    // Add country code without validation
    phoneInputField.addEventListener('input', function() {
        if (phoneInputField.value.trim()) {
            phoneInputField.value = iti.getNumber(intlTelInputUtils.numberFormat.INTERNATIONAL);
        }
    });
}

// Initialize phone inputs on page load
document.addEventListener('DOMContentLoaded', function() {
    const phoneInputField = document.querySelector('#phone_number');
    if (phoneInputField) {
        initializePhoneInput(phoneInputField);
    }
});

// Create a MutationObserver to watch for dynamically added phone inputs
let observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
        mutation.addedNodes.forEach(function(node) {
            if (node.nodeType === 1) { // ELEMENT_NODE
                const phoneInputs = node.matches('#phone_number') ? [node] : node.querySelectorAll('#phone_number');
                phoneInputs.forEach(function(input) {
                    if (!input.classList.contains('iti-initialized')) {
                        initializePhoneInput(input);
                        input.classList.add('iti-initialized');
                    }
                });
            }
        });
    });
});

// Start observing the document with the configured parameters
observer.observe(document.body, {
    childList: true,
    subtree: true
});