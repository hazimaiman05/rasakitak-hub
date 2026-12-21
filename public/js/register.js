const form = document.querySelector('form');

const rules = {
    full_name: [/^[\p{L} '\-.@\/]{3,100}$/u, "3-100 characters; letters, spaces and ' - . @ / only."],
    email: [/^(?=.{1,100}$)[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email (max 100 characters).'],
    contact_no: [/^(01|\+601)\d{8,9}$/, 'Enter a mobile number, e.g. 0128765432.'],
    address: [/^.{10,200}$/, 'Address must be 10-200 characters.'],
    postcode: [/^\d{5}$/, 'Postcode must be 5 digits.'],
    city: [/^.{1,60}$/, 'Enter your city (max 60 characters).'],
    password: [/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{10,64}$/,
        '10-64 characters with uppercase, lowercase, number and symbol.']
};

function validate() {
    for (const [name, [pattern, message]] of Object.entries(rules)) {
        const input = form.elements[name];
        if (!input) continue; // this form doesn't have that field
        const value = name === 'password' ? input.value : input.value.trim();
        input.setCustomValidity(pattern.test(value) ? '' : message);
    }

    const confirm = form.elements.confirm;
    if (confirm) {
        confirm.setCustomValidity(
            confirm.value === form.elements.password.value ? '' : 'Passwords do not match.');
    }
}

form.addEventListener('input', validate);
form.querySelector('button').addEventListener('click', validate);