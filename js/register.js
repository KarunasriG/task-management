document
  .getElementById("registerForm")
  .addEventListener("submit", async (e) => {
    e.preventDefault();

    const first_name = document.getElementById("first_name").value.trim();
    const last_name = document.getElementById("last_name").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value.trim();
    const confirm_password = document
      .getElementById("confirm_password")
      .value.trim();
    const role = document.getElementById("role").value;

    if (password !== confirm_password) {
      Swal.fire({
        icon: "error",
        title: "Error",
        text: "Passwords do not match",
      });
      return;
    }

    const registerBtn = document.getElementById("registerBtn");
    registerBtn.disabled = true;
    registerBtn.innerText = "Registering...";

    const response = await authAPI.register({
      first_name,
      last_name,
      email,
      password,
      confirm_password,
      role,
    });

    console.log("Response:", response);
    if (response.status) {
      Swal.fire({
        icon: "success",
        title: "Success",
        text: response.message,
        timer: 1500,
        showConfirmButton: false,
      }).then(() => {
        // Both are in the same 'pages' folder
        window.location.href = "login.html";
      });
    } else {
      Swal.fire({
        icon: "error",
        title: "Error",
        text: response.message,
      });
    }

    registerBtn.disabled = false;
    registerBtn.innerText = "Register";
  });
