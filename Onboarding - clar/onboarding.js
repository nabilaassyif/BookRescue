const USERS_KEY = "bookrescue_users";
const OTP_KEY = "bookrescue_otp";
const OTP_TTL_MS = 5 * 60 * 1000;

function loadUsers() {
  try {
    const saved = JSON.parse(localStorage.getItem(USERS_KEY) || "null");
    if (Array.isArray(saved)) return saved;
  } catch (_) {
    /* simpan ulang data awal */
  }
  const seed = [
    { name: "Nabila Assyifa", email: "nabila@bookrescue.com", phone: "081234567890" },
  ];
  localStorage.setItem(USERS_KEY, JSON.stringify(seed));
  return seed;
}

function saveUsers(users) {
  localStorage.setItem(USERS_KEY, JSON.stringify(users));
}

function phoneOk(phone) {
  return /^08[0-9]{8,11}$/.test(phone);
}

function setMessage(form, html, ok) {
  const msg = form.querySelector(".message");
  if (!msg) return;
  msg.style.color = ok ? "#267a51" : "#d93025";
  msg.innerHTML = html;
}

function readOtp() {
  try {
    return JSON.parse(sessionStorage.getItem(OTP_KEY) || "null");
  } catch (_) {
    return null;
  }
}

function issueOtp(phone, purpose) {
  const code = String(Math.floor(Math.random() * 100000)).padStart(5, "0");
  sessionStorage.setItem(
    OTP_KEY,
    JSON.stringify({
      phone,
      code,
      purpose,
      expires: Date.now() + OTP_TTL_MS,
      attempts: 0,
    })
  );
  return code;
}

function enteredCode(form) {
  return [...form.querySelectorAll(".inputCode input")].map((box) => box.value).join("");
}

function formPurpose(form) {
  return form.querySelector("#phoneNumSignup") ? "signup" : "signin";
}

function phoneInput(form) {
  return form.querySelector("#phoneNumSignup, #signin-phone");
}

function sendCode(form) {
  const input = phoneInput(form);
  const phone = (input && input.value.trim()) || "";
  const purpose = formPurpose(form);

  if (!phone) {
    setMessage(form, "Masukkan nomor telepon terlebih dahulu.", false);
    return;
  }
  if (!phoneOk(phone)) {
    setMessage(form, "Format nomor telepon tidak valid (harus diawali 08 dan 10–13 digit).", false);
    return;
  }

  const users = loadUsers();
  if (purpose === "signin" && !users.some((user) => user.phone === phone)) {
    setMessage(form, "Nomor telepon belum terdaftar. Silakan Sign Up terlebih dahulu.", false);
    return;
  }
  if (purpose === "signup" && users.some((user) => user.phone === phone)) {
    setMessage(form, "Nomor ini sudah terdaftar. Silakan Sign In.", false);
    return;
  }

  const code = issueOtp(phone, purpose);
  setMessage(
    form,
    `Kode 5 digit terkirim ke ${phone}. Berlaku 5 menit. (Simulasi SMS: <strong>${code}</strong>)`,
    true
  );
  const firstBox = form.querySelector(".inputCode input");
  if (firstBox) firstBox.focus();
}

function submitAuth(form) {
  const purpose = formPurpose(form);
  const phone = (phoneInput(form).value || "").trim();
  const code = enteredCode(form);
  const pending = readOtp();

  if (purpose === "signup") {
    const name = (form.querySelector("#name").value || "").trim();
    const email = (form.querySelector("#email").value || "").trim();
    if (!name || !email || !phone) {
      setMessage(form, "Nama, Email, dan No. Telp wajib diisi.", false);
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setMessage(form, "Format email tidak valid.", false);
      return;
    }
    const users = loadUsers();
    if (users.some((user) => user.email.toLowerCase() === email.toLowerCase())) {
      setMessage(form, "Email sudah terdaftar. Silakan Sign In.", false);
      return;
    }
    if (users.some((user) => user.phone === phone)) {
      setMessage(form, "Nomor telepon sudah terdaftar. Silakan Sign In.", false);
      return;
    }
  } else if (!phone) {
    setMessage(form, "Nomor telepon wajib diisi.", false);
    return;
  }

  if (!phoneOk(phone)) {
    setMessage(form, "Format nomor telepon tidak valid (harus diawali 08 dan 10–13 digit).", false);
    return;
  }
  if (!pending || pending.purpose !== purpose) {
    setMessage(form, "Silakan klik 'Kirim kode' terlebih dahulu.", false);
    return;
  }
  if (pending.phone !== phone) {
    setMessage(form, "Nomor telepon berubah. Silakan kirim ulang kode ke nomor baru.", false);
    return;
  }
  if (Date.now() > pending.expires) {
    sessionStorage.removeItem(OTP_KEY);
    setMessage(form, "Kode kedaluwarsa. Silakan kirim ulang kode.", false);
    return;
  }
  if (code.length !== 5 || code !== pending.code) {
    pending.attempts = (pending.attempts || 0) + 1;
    if (pending.attempts >= 5) {
      sessionStorage.removeItem(OTP_KEY);
      setMessage(form, "Terlalu banyak percobaan. Silakan kirim ulang kode.", false);
      return;
    }
    sessionStorage.setItem(OTP_KEY, JSON.stringify(pending));
    setMessage(form, "Kode verifikasi 5 digit salah atau belum lengkap.", false);
    return;
  }

  sessionStorage.removeItem(OTP_KEY);

  if (purpose === "signup") {
    const name = form.querySelector("#name").value.trim();
    const email = form.querySelector("#email").value.trim();
    const users = loadUsers();
    users.push({ name, email, phone });
    saveUsers(users);
    sessionStorage.setItem("bookrescue_session", JSON.stringify({ name, email, phone }));
  } else {
    const user = loadUsers().find((item) => item.phone === phone);
    sessionStorage.setItem("bookrescue_session", JSON.stringify(user));
  }

  window.location.href = "../Home - clar/home.html";
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".inputCode").forEach((row) => {
    const boxes = [...row.querySelectorAll("input")];

    boxes.forEach((box, index) => {
      box.addEventListener("input", () => {
        box.value = box.value.replace(/\D/g, "").slice(-1);
        if (box.value && boxes[index + 1]) {
          boxes[index + 1].focus();
        }
      });

      box.addEventListener("keydown", (e) => {
        if (e.key === "Backspace" && !box.value && boxes[index - 1]) {
          boxes[index - 1].focus();
        }
      });

      box.addEventListener("paste", (e) => {
        const pasted = (e.clipboardData || window.clipboardData)
          .getData("text")
          .replace(/\D/g, "")
          .slice(0, boxes.length);

        if (!pasted) return;
        e.preventDefault();
        pasted.split("").forEach((digit, i) => {
          boxes[i].value = digit;
        });
        boxes[Math.min(pasted.length, boxes.length - 1)].focus();
      });
    });
  });

  document.querySelectorAll("[data-send-code]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const form = btn.closest("form");
      if (form) sendCode(form);
    });
  });

  document.querySelectorAll("form[data-form]").forEach((form) => {
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      submitAuth(form);
    });
  });
});
