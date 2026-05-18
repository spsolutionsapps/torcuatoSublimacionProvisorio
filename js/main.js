(function () {
  const modal = document.getElementById("contact-modal");
  if (!modal) return;

  const openers = document.querySelectorAll("[data-open-contact]");
  const closers = document.querySelectorAll("[data-close-contact]");
  const form = document.getElementById("contact-form");
  const formMessage = document.getElementById("contact-form-message");
  const submitBtn = document.getElementById("contact-submit");

  function openModal() {
    modal.classList.remove("hidden");
    modal.classList.add("flex");
    document.body.classList.add("overflow-hidden");
    const first = form?.querySelector("input, textarea");
    first?.focus();
  }

  function closeModal() {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
    document.body.classList.remove("overflow-hidden");
    if (formMessage) {
      formMessage.classList.add("hidden");
      formMessage.textContent = "";
    }
  }

  openers.forEach((el) => el.addEventListener("click", openModal));
  closers.forEach((el) => el.addEventListener("click", closeModal));

  modal.addEventListener("click", (e) => {
    if (e.target === modal) closeModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && modal.classList.contains("flex")) closeModal();
  });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!submitBtn || !formMessage) return;

    formMessage.classList.add("hidden");
    submitBtn.disabled = true;
    const prevText = submitBtn.textContent;
    submitBtn.textContent = "Enviando…";

    const payload = {
      nombre: form.nombre.value.trim(),
      email: form.email.value.trim(),
      telefono: form.telefono.value.trim(),
      consulta: form.consulta.value.trim(),
    };

    try {
      const res = await fetch("php/send-contact.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => ({}));

      formMessage.classList.remove("hidden");
      if (data.ok) {
        formMessage.className =
          "rounded-xl border border-green-500/40 bg-green-500/10 px-4 py-3 text-sm text-green-200";
        formMessage.textContent = data.message || "¡Listo! Te respondemos pronto.";
        form.reset();
      } else {
        formMessage.className =
          "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
        formMessage.textContent =
          data.message || "No se pudo enviar. Probá de nuevo en unos minutos.";
      }
    } catch {
      formMessage.classList.remove("hidden");
      formMessage.className =
        "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
      formMessage.textContent = "Error de conexión. Revisá tu red e intentá de nuevo.";
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = prevText;
    }
  });
})();
