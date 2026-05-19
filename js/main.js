(function () {
  function refreshBodyLock() {
    const c = document.getElementById("contact-modal");
    const v = document.getElementById("cv-modal");
    const contactOpen = c?.classList.contains("flex");
    const cvOpen = v?.classList.contains("flex");
    if (contactOpen || cvOpen) {
      document.body.classList.add("overflow-hidden");
    } else {
      document.body.classList.remove("overflow-hidden");
    }
  }

  function closeModal(modal, extras) {
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
    if (extras?.clearMessage && extras.msgEl) {
      extras.msgEl.classList.add("hidden");
      extras.msgEl.textContent = "";
    }
    refreshBodyLock();
  }

  function openModalExclusive(openModalEl, closeOthers) {
    closeOthers.forEach(({ modal, extras }) => closeModal(modal, extras));
    if (!openModalEl) return;
    openModalEl.classList.remove("hidden");
    openModalEl.classList.add("flex");
    refreshBodyLock();
  }

  /* ——— Contacto ——— */
  const contactModal = document.getElementById("contact-modal");
  const cvModal = document.getElementById("cv-modal");

  const contactForm = document.getElementById("contact-form");
  const contactMsg = document.getElementById("contact-form-message");
  const contactSubmit = document.getElementById("contact-submit");

  function openContact() {
    openModalExclusive(contactModal, [
      { modal: cvModal, extras: { clearMessage: true, msgEl: document.getElementById("cv-form-message") } },
    ]);
    const first = contactForm?.querySelector("input, textarea");
    first?.focus();
  }

  function closeContact() {
    closeModal(contactModal, { clearMessage: true, msgEl: contactMsg });
  }

  document.querySelectorAll("[data-open-contact]").forEach((el) => {
    el.addEventListener("click", openContact);
  });
  document.querySelectorAll("[data-close-contact]").forEach((el) => {
    el.addEventListener("click", closeContact);
  });

  contactModal?.addEventListener("click", (e) => {
    if (e.target === contactModal) closeContact();
  });

  contactForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!contactSubmit || !contactMsg) return;

    contactMsg.classList.add("hidden");
    contactSubmit.disabled = true;
    const prevText = contactSubmit.textContent;
    contactSubmit.textContent = "Enviando…";

    const payload = {
      nombre: contactForm.nombre.value.trim(),
      email: contactForm.email.value.trim(),
      telefono: contactForm.telefono.value.trim(),
      consulta: contactForm.consulta.value.trim(),
    };

    try {
      const res = await fetch("php/send-contact.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => ({}));

      contactMsg.classList.remove("hidden");
      if (data.ok) {
        contactMsg.className =
          "rounded-xl border border-green-500/40 bg-green-500/10 px-4 py-3 text-sm text-green-200";
        contactMsg.textContent = data.message || "¡Listo! Te respondemos pronto.";
        contactForm.reset();
      } else {
        contactMsg.className =
          "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
        contactMsg.textContent =
          data.message || "No se pudo enviar. Probá de nuevo en unos minutos.";
      }
    } catch {
      contactMsg.classList.remove("hidden");
      contactMsg.className =
        "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
      contactMsg.textContent = "Error de conexión. Revisá tu red e intentá de nuevo.";
    } finally {
      contactSubmit.disabled = false;
      contactSubmit.textContent = prevText;
    }
  });

  /* ——— CV / Trabaja ——— */
  const cvForm = document.getElementById("cv-form");
  const cvMsg = document.getElementById("cv-form-message");
  const cvSubmit = document.getElementById("cv-submit");

  function openCv() {
    openModalExclusive(cvModal, [
      { modal: contactModal, extras: { clearMessage: true, msgEl: contactMsg } },
    ]);
    const first = cvForm?.querySelector("input, textarea");
    first?.focus();
  }

  function closeCv() {
    closeModal(cvModal, { clearMessage: true, msgEl: cvMsg });
  }

  document.querySelectorAll("[data-open-cv]").forEach((el) => {
    el.addEventListener("click", openCv);
  });
  document.querySelectorAll("[data-close-cv]").forEach((el) => {
    el.addEventListener("click", closeCv);
  });

  cvModal?.addEventListener("click", (e) => {
    if (e.target === cvModal) closeCv();
  });

  cvForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!cvSubmit || !cvMsg) return;

    cvMsg.classList.add("hidden");
    cvSubmit.disabled = true;
    const prevText = cvSubmit.textContent;
    cvSubmit.textContent = "Enviando…";

    const fd = new FormData(cvForm);

    try {
      const res = await fetch("php/send-cv.php", {
        method: "POST",
        body: fd,
      });
      const data = await res.json().catch(() => ({}));

      cvMsg.classList.remove("hidden");
      if (data.ok) {
        cvMsg.className =
          "rounded-xl border border-green-500/40 bg-green-500/10 px-4 py-3 text-sm text-green-200";
        cvMsg.textContent = data.message || "¡Recibimos tu curriculum!";
        cvForm.reset();
      } else {
        cvMsg.className =
          "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
        cvMsg.textContent =
          data.message || "No se pudo enviar. Revisá el archivo e intentá de nuevo.";
      }
    } catch {
      cvMsg.classList.remove("hidden");
      cvMsg.className =
        "rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200";
      cvMsg.textContent = "Error de conexión. Revisá tu red e intentá de nuevo.";
    } finally {
      cvSubmit.disabled = false;
      cvSubmit.textContent = prevText;
    }
  });

  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    if (cvModal?.classList.contains("flex")) closeCv();
    else if (contactModal?.classList.contains("flex")) closeContact();
  });
})();
