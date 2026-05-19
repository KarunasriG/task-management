document.getElementById("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();

  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();

  const loginBtn = document.getElementById("loginBtn");
  loginBtn.disabled = true;
  loginBtn.innerText = "Signing in...";

  const response = await authAPI.login({ email, password });

  if (response.status) {
    localStorage.setItem("token", response.data.token);

    localStorage.setItem("user", JSON.stringify(response.data));

    Swal.fire({
      icon: "success",
      title: "Success",
      text: response.message,
      timer: 1500,
      showConfirmButton: false,
    }).then(() => {
      window.location.href = "../index.html";
    });
  } else {
    Swal.fire({
      icon: "error",
      title: "Error",
      text: response.message,
    });
  }

  loginBtn.disabled = false;
  loginBtn.innerText = "Sign In";
});
