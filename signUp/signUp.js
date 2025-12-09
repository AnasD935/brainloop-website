const signUpButton = document.getElementById('signUp');
const signInButton = document.getElementById('signIn');
const container = document.getElementById('container');

signUpButton.addEventListener('click', () => {
    container.classList.add("right-panel-active");
});

signInButton.addEventListener('click', () => {
    container.classList.remove("right-panel-active");
});

window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    if(urlParams.get('signup') === 'success') {
        // Create popup
        const popup = document.createElement('div');
        popup.innerText = "Account created successfully! You can now login.";
        popup.style.position = "fixed";
        popup.style.top = "-100px"; 
        popup.style.left = "50%";
        popup.style.transform = "translateX(-50%)";
        popup.style.backgroundColor = "#00e098";
        popup.style.color = "#FFF";
        popup.style.padding = "15px 25px";
        popup.style.borderRadius = "10px";
        popup.style.boxShadow = "0 5px 15px rgba(0,0,0,0.3)";
        popup.style.fontSize = "16px";
        popup.style.zIndex = "9999";
        popup.style.transition = "top 0.5s ease"; 
        document.body.appendChild(popup);

        setTimeout(() => {
            popup.style.top = "20px";
        }, 100);

        setTimeout(() => {
            popup.style.top = "-100px";
        }, 3100); 

        setTimeout(() => {
            popup.remove();
        }, 3600); 

        window.history.replaceState({}, document.title, window.location.pathname);
    }
});

window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);

    // Password error
    if(urlParams.get('error') === 'password') {
        const passwordError = document.getElementById('passwordError');
        passwordError.innerText = "Incorrect password. Please try again.";
        // Optional: focus on password field
        document.getElementById('password').focus();
    }

    // Email error
    if(urlParams.get('error') === 'email') {
        const emailInput = document.querySelector('input[name="email"]');
        const emailError = document.createElement('span');
        emailError.innerText = "Email not found.";
        emailError.style.color = "red";
        emailError.style.fontSize = "12px";
        emailInput.parentNode.insertBefore(emailError, emailInput.nextSibling);
        emailInput.focus();
    }

    // Clean URL so errors don't appear on refresh
    if(urlParams.get('error')) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
