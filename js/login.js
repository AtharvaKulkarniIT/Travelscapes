document.addEventListener("DOMContentLoaded", function () {
    const container = document.getElementById("container");
    const showSignup = function () {
        container.classList.add("right-panel-active");
    };
    const showSignin = function () {
        container.classList.remove("right-panel-active");
    };

    ["signUp", "mobileSignUp"].forEach(function (id) {
        const button = document.getElementById(id);
        if (button) button.addEventListener("click", showSignup);
    });
    ["signIn", "mobileSignIn"].forEach(function (id) {
        const button = document.getElementById(id);
        if (button) button.addEventListener("click", showSignin);
    });
});
