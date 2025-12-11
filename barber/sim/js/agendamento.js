document.addEventListener("DOMContentLoaded", () => {
  const serviceRadios = document.querySelectorAll('input[name="service_id"]');
  const professionalRadios = document.querySelectorAll(
    'input[name="professional_id"]'
  );
  const timeButtons = document.querySelectorAll(".time-slot");
  const timeInput = document.getElementById("time");
  const dateInput = document.getElementById("date");

  const sumService = document.getElementById("summary-service");
  const sumProfessional = document.getElementById("summary-professional");
  const sumDate = document.getElementById("summary-date");
  const sumTime = document.getElementById("summary-time");
  const sumDuration = document.getElementById("summary-duration");
  const sumPrice = document.getElementById("summary-price");

  function updateSummary() {
    const s = document.querySelector('input[name="service_id"]:checked');
    if (s && sumService && sumDuration && sumPrice) {
      const card = s.closest(".booking-service-card");
      const name = card.querySelector("h3").textContent;
      const duration = s.dataset.duration;
      const price = s.dataset.price;
      sumService.textContent = name;
      sumDuration.textContent = duration + " min";
      sumPrice.textContent =
        "R$ " + parseFloat(price).toFixed(2).replace(".", ",");
    }

    const p = document.querySelector('input[name="professional_id"]:checked');
    if (p && sumProfessional) {
      const card = p.closest(".booking-professional-card");
      const name = card.querySelector("h3").textContent;
      sumProfessional.textContent = name;
    }

    if (dateInput && dateInput.value && sumDate) {
      sumDate.textContent = dateInput.value.split("-").reverse().join("/");
    }

    if (timeInput && timeInput.value && sumTime) {
      sumTime.textContent = timeInput.value;
    }
  }

  // Serviço
  serviceRadios.forEach((r) => {
    r.addEventListener("change", updateSummary);
  });

  // Profissional
  professionalRadios.forEach((r) => {
    r.addEventListener("change", updateSummary);
  });

  // Horário
  timeButtons.forEach((btn) => {
    btn.addEventListener("click", () => {
      if (btn.dataset.available === "0") {
        return; // futuro: horários indisponíveis
      }
      timeButtons.forEach((b) => b.classList.remove("selected"));
      btn.classList.add("selected");
      if (timeInput) {
        timeInput.value = btn.dataset.time;
      }
      updateSummary();
    });
  });

  // Data: bloquear domingos e atualizar sumário
  if (dateInput) {
    dateInput.addEventListener("change", () => {
      if (!dateInput.value) return;
      const d = new Date(dateInput.value + "T00:00:00");
      const day = d.getDay(); // 0 = domingo
      if (day === 0) {
        alert(
          "A barbearia não atende aos domingos. Por favor, escolha outro dia."
        );
        dateInput.value = "";
        if (sumDate) sumDate.textContent = "—";
        return;
      }
      updateSummary();
    });
  }

  // Inicializar sumário se houver dados pré-preenchidos (ex.: pós-erro)
  updateSummary();
});

(function () {
    function initFlatpickr() {
        console.log('initFlatpickr chamado (arquivo externo)'); // DEBUG

        const dateVisible = document.getElementById('date-visible');
        const dateHidden = document.getElementById('date');
        const dateError = document.getElementById('date-error');

        if (!dateVisible || !dateHidden) {
            console.warn('Inputs de data não encontrados');
            return;
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const maxDate = new Date(today.getTime());
        maxDate.setMonth(maxDate.getMonth() + 3);

        if (typeof flatpickr === 'undefined') {
            console.error('flatpickr não está definido. Verifique se os scripts da CDN foram carregados.');
            return;
        }

        flatpickr(dateVisible, {
            locale: flatpickr.l10ns ? flatpickr.l10ns.pt : 'pt',
            dateFormat: "d/m/Y",
            altInput: false,
            minDate: today,
            maxDate: maxDate,
            disable: [
                function (date) {
                    // desabilita domingos
                    return date.getDay() === 0;
                }
            ],
            onChange: function (selectedDates) {
                if (dateError) {
                    dateError.textContent = "";
                }
                if (selectedDates.length === 0) {
                    dateHidden.value = "";
                    return;
                }
                const d = selectedDates[0];
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                dateHidden.value = `${yyyy}-${mm}-${dd}`;
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFlatpickr);
    } else {
        initFlatpickr();
    }
})();
