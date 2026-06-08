(() => {
    const slidesPerView = 3;
    const sliderState = new Map();
    let lastFocusedElement = null;

    function getSlides(sliderId) {
        return Array.from(document.querySelectorAll(`#${sliderId} .slayt .slaytkart`));
    }

    function normalizeIndex(index, totalSlides) {
        if (totalSlides <= slidesPerView) {
            return 0;
        }

        if (index < 0) {
            return Math.max(totalSlides - slidesPerView, 0);
        }

        if (index >= totalSlides) {
            return 0;
        }

        return index;
    }

    function updateSlide(sliderId) {
        const slides = getSlides(sliderId);
        if (!slides.length) {
            return;
        }

        const currentIndex = normalizeIndex(sliderState.get(sliderId) || 0, slides.length);
        sliderState.set(sliderId, currentIndex);

        slides.forEach((slide, index) => {
            const isVisible = index >= currentIndex && index < currentIndex + slidesPerView;
            slide.style.display = isVisible ? "flex" : "none";
        });
    }

    window.changeSlide = function changeSlide(sliderId, direction) {
        const slides = getSlides(sliderId);
        if (!slides.length) {
            return;
        }

        const nextIndex = normalizeIndex((sliderState.get(sliderId) || 0) + (direction * slidesPerView), slides.length);
        sliderState.set(sliderId, nextIndex);
        updateSlide(sliderId);
    };

    function getFocusableElements(container) {
        return Array.from(container.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter((element) => element.offsetParent !== null);
    }

    function setupPriceModal() {
        const modal = document.getElementById("priceModal");
        const priceLink = document.getElementById("priceLink");
        const closeButton = modal ? modal.querySelector(".close") : null;

        if (!modal || !priceLink || !closeButton) {
            return;
        }

        modal.setAttribute("aria-hidden", "true");
        modal.setAttribute("role", "dialog");
        modal.setAttribute("aria-modal", "true");
        closeButton.setAttribute("tabindex", "0");
        closeButton.setAttribute("role", "button");
        closeButton.setAttribute("aria-label", "Fiyat penceresini kapat");

        const closeModal = () => {
            modal.style.display = "none";
            modal.setAttribute("aria-hidden", "true");
            if (lastFocusedElement) {
                lastFocusedElement.focus();
            }
        };

        const openModal = (event) => {
            event.preventDefault();
            lastFocusedElement = document.activeElement;
            modal.style.display = "block";
            modal.setAttribute("aria-hidden", "false");
            const focusableElements = getFocusableElements(modal);
            (focusableElements[0] || closeButton).focus();
        };

        priceLink.addEventListener("click", openModal);
        closeButton.addEventListener("click", closeModal);
        closeButton.addEventListener("keydown", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                closeModal();
            }
        });

        window.addEventListener("click", (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });

        window.addEventListener("keydown", (event) => {
            if (modal.style.display !== "block") {
                return;
            }

            if (event.key === "Escape") {
                closeModal();
                return;
            }

            if (event.key !== "Tab") {
                return;
            }

            const focusableElements = getFocusableElements(modal);
            if (!focusableElements.length) {
                return;
            }

            const first = focusableElements[0];
            const last = focusableElements[focusableElements.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    function hardenExternalLinks() {
        document.querySelectorAll('a[target="_blank"]').forEach((link) => {
            link.setAttribute("rel", "noopener noreferrer");
        });
    }

    function setupSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener("click", (event) => {
                const targetId = link.getAttribute("href");
                if (!targetId || targetId === "#") {
                    return;
                }

                const target = document.querySelector(targetId);
                if (!target) {
                    return;
                }

                event.preventDefault();
                target.scrollIntoView({ behavior: "smooth", block: "start" });
            });
        });
    }

    function setupNavbar() {
        const fixedHeader = document.querySelector(".fixedicin");
        const header = fixedHeader ? fixedHeader.querySelector("header") : document.querySelector("header");
        const menu = header ? header.querySelector(".menu") : null;

        if (fixedHeader) {
            const updateScrolledState = () => {
                fixedHeader.classList.toggle("is-scrolled", window.scrollY > 50);
            };
            updateScrolledState();
            window.addEventListener("scroll", updateScrolledState, { passive: true });
        }

        if (!header || !menu) {
            return;
        }

        if (!header.querySelector(".site-menu-toggle")) {
            const toggle = document.createElement("button");
            toggle.type = "button";
            toggle.className = "site-menu-toggle";
            toggle.setAttribute("aria-label", "Menüyü aç veya kapat");
            toggle.setAttribute("aria-expanded", "false");
            toggle.innerHTML = '<span aria-hidden="true">☰</span>';
            header.insertBefore(toggle, menu);

            toggle.addEventListener("click", () => {
                const isOpen = toggle.getAttribute("aria-expanded") === "true";
                toggle.setAttribute("aria-expanded", String(!isOpen));
                menu.classList.toggle("is-open", !isOpen);
            });

            menu.querySelectorAll("a").forEach((link) => {
                link.addEventListener("click", () => {
                    toggle.setAttribute("aria-expanded", "false");
                    menu.classList.remove("is-open");
                });
            });
        }
    }

    function setupThemeToggle() {
        if (document.body.classList.contains("hms-body")) {
            return;
        }

        const root = document.documentElement;
        const savedTheme = localStorage.getItem("theme");
        const activeTheme = savedTheme || "light";
        const header = document.querySelector("header");

        root.setAttribute("data-theme", activeTheme);

        if (!header) {
            return;
        }

        const themeHost = header.querySelector(".menuButonlar, .menuButonlar2, .menuButonlar3, .headericerik, .headericerik2, .headericerik3") || header;
        if (themeHost.querySelector(".theme-toggle")) {
            return;
        }

        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "theme-toggle";
        toggle.setAttribute("aria-label", "Tema değiştir");

        const updateLabel = () => {
            const isDark = root.getAttribute("data-theme") === "dark";
            toggle.textContent = isDark ? "Acik" : "Koyu";
            toggle.title = isDark ? "Acik tema" : "Koyu tema";
        };

        updateLabel();
        themeHost.appendChild(toggle);

        toggle.addEventListener("click", () => {
            const nextTheme = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
            root.setAttribute("data-theme", nextTheme);
            localStorage.setItem("theme", nextTheme);
            updateLabel();
        });
    }

    function setupScrollAnimations() {
        const animatedSelectors = [
            ".hizmet-kart",
            ".blog-kart",
            ".hastanelerimizkart",
            ".hastanelerimizkart2",
            ".bashekim-kart",
            ".doktor-kart",
            ".birim-kart",
            ".iletisim-kart",
            ".bolum-bilgi",
            ".bolum-hastaneler"
        ];
        const animatedElements = document.querySelectorAll(animatedSelectors.join(","));

        animatedElements.forEach((element) => {
            element.setAttribute("data-animate", "");
        });

        if (!("IntersectionObserver" in window)) {
            animatedElements.forEach((element) => element.classList.add("in-view"));
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("in-view");
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        animatedElements.forEach((element) => observer.observe(element));
    }

    function setupFormValidation() {
        document.querySelectorAll("form").forEach((form) => {
            form.addEventListener("submit", (event) => {
                form.querySelectorAll(".is-invalid").forEach((field) => field.classList.remove("is-invalid"));

                if (form.checkValidity()) {
                    return;
                }

                event.preventDefault();
                form.querySelectorAll(":invalid").forEach((field) => field.classList.add("is-invalid"));
                const firstInvalid = form.querySelector(":invalid");
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            });
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        ["slider1", "slider2"].forEach(updateSlide);
        setupPriceModal();
        hardenExternalLinks();
        setupSmoothScroll();
        setupNavbar();
        setupThemeToggle();
        setupScrollAnimations();
        setupFormValidation();
    });
})();

(() => {
    function parseJsonScript(id) {
        const node = document.getElementById(id);
        if (!node) {
            return [];
        }

        try {
            return JSON.parse(node.textContent || "[]");
        } catch (error) {
            return [];
        }
    }

    function setFeedback(form, message, type = "success") {
        const feedback = form.querySelector(".hms-inline-feedback");
        if (!feedback) {
            return;
        }

        feedback.textContent = message;
        feedback.style.color = type === "error" ? "#9f1239" : "#0f513d";
    }

    function setupHmsMenu() {
        const toggle = document.querySelector(".hms-menu-toggle");
        const nav = document.querySelector(".hms-nav");

        if (!toggle || !nav) {
            return;
        }

        toggle.addEventListener("click", () => {
            nav.classList.toggle("is-open");
        });
    }

    function validateHmsForm(form) {
        const tcFields = form.querySelectorAll('input[name="tc"]');
        const phoneFields = form.querySelectorAll('input[name="phone"]');
        let valid = true;

        form.querySelectorAll(".is-invalid").forEach((field) => field.classList.remove("is-invalid"));

        form.querySelectorAll("[required]").forEach((field) => {
            if (!field.value.trim()) {
                field.classList.add("is-invalid");
                valid = false;
            }
        });

        tcFields.forEach((field) => {
            if (field.offsetParent !== null && field.value && !/^[1-9][0-9]{10}$/.test(field.value.trim())) {
                field.classList.add("is-invalid");
                valid = false;
            }
        });

        phoneFields.forEach((field) => {
            if (field.offsetParent !== null && field.value && !/^[0-9\s()+-]{10,18}$/.test(field.value.trim())) {
                field.classList.add("is-invalid");
                valid = false;
            }
        });

        if (!valid) {
            setFeedback(form, "Lütfen kırmızı işaretli alanları kontrol edin.", "error");
        } else {
            setFeedback(form, "Bilgiler geçerli, işlem gönderiliyor.");
        }

        return valid;
    }

    function setupHmsForms() {
        document.querySelectorAll("[data-hms-form]").forEach((form) => {
            form.addEventListener("submit", (event) => {
                if (!validateHmsForm(form)) {
                    event.preventDefault();
                    const firstInvalid = form.querySelector(".is-invalid");
                    if (firstInvalid) {
                        firstInvalid.focus();
                    }
                    return;
                }

                if (form.dataset.hmsForm === "appointment") {
                    saveAppointmentHistory(form);
                }
            });
        });
    }

    function setupPatientMode() {
        const radios = document.querySelectorAll('input[name="patient_mode"]');
        const existing = document.querySelector(".hms-existing-patient");
        const fresh = document.querySelector(".hms-new-patient");

        if (!radios.length || !existing || !fresh) {
            return;
        }

        const update = () => {
            const mode = document.querySelector('input[name="patient_mode"]:checked')?.value || "existing";
            existing.hidden = mode !== "existing";
            fresh.hidden = mode !== "new";
            existing.querySelectorAll("select").forEach((field) => {
                field.required = mode === "existing";
            });
            fresh.querySelectorAll('input[name="first_name"], input[name="last_name"], input[name="tc"], input[name="phone"], input[name="email"]').forEach((field) => {
                field.required = mode === "new";
            });
        };

        radios.forEach((radio) => radio.addEventListener("change", update));
        update();
    }

    function setupDoctorFilter() {
        const filter = document.getElementById("doctorDepartmentFilter");
        const cards = Array.from(document.querySelectorAll(".hms-doctor-card"));
        const count = document.getElementById("doctorCount");

        if (!filter || !cards.length) {
            return;
        }

        filter.addEventListener("change", () => {
            let visible = 0;
            cards.forEach((card) => {
                const show = filter.value === "all" || card.dataset.department === filter.value;
                card.hidden = !show;
                if (show) {
                    visible += 1;
                }
            });
            if (count) {
                count.textContent = `${visible} doktor`;
            }
        });
    }

    function getTakenHours(appointments, doctorId, date) {
        return appointments
            .filter((appointment) => appointment.doctor_id === doctorId && appointment.date === date && appointment.status !== "İptal")
            .map((appointment) => appointment.time);
    }

    function setupAppointmentPicker() {
        const departmentSelect = document.getElementById("appointmentDepartment");
        const doctorSelect = document.getElementById("appointmentDoctor");
        const dateInput = document.getElementById("appointmentDate");
        const timeSelect = document.getElementById("appointmentTime");
        const doctors = parseJsonScript("hmsDoctorsData");
        const appointments = parseJsonScript("hmsAppointmentsData");

        if (!departmentSelect || !doctorSelect || !dateInput || !timeSelect || !doctors.length) {
            return;
        }

        const fillDoctors = () => {
            const department = departmentSelect.value;
            const matchingDoctors = doctors.filter((doctor) => doctor.department === department);
            doctorSelect.innerHTML = '<option value="">Doktor seçiniz</option>';
            matchingDoctors.forEach((doctor) => {
                const option = document.createElement("option");
                option.value = doctor.id;
                option.textContent = `${doctor.name} (${doctor.title})`;
                doctorSelect.appendChild(option);
            });
            fillHours();
        };

        const fillHours = () => {
            const doctor = doctors.find((item) => item.id === doctorSelect.value);
            const date = dateInput.value;
            timeSelect.innerHTML = '<option value="">Saat seçiniz</option>';

            if (!doctor || !date) {
                timeSelect.innerHTML = '<option value="">Önce doktor ve tarih seçiniz</option>';
                return;
            }

            const taken = getTakenHours(appointments, doctor.id, date);
            const available = (doctor.hours || []).filter((hour) => !taken.includes(hour));

            if (!available.length) {
                timeSelect.innerHTML = '<option value="">Uygun saat bulunamadı</option>';
                return;
            }

            available.forEach((hour) => {
                const option = document.createElement("option");
                option.value = hour;
                option.textContent = hour;
                timeSelect.appendChild(option);
            });
        };

        departmentSelect.addEventListener("change", fillDoctors);
        doctorSelect.addEventListener("change", fillHours);
        dateInput.addEventListener("change", fillHours);
    }

    function saveAppointmentHistory(form) {
        const department = form.querySelector('[name="department"]')?.value || "";
        const doctorSelect = form.querySelector('[name="doctor_id"]');
        const doctor = doctorSelect?.selectedOptions?.[0]?.textContent || "";
        const date = form.querySelector('[name="date"]')?.value || "";
        const time = form.querySelector('[name="time"]')?.value || "";

        if (!department || !doctor || !date || !time) {
            return;
        }

        const history = JSON.parse(localStorage.getItem("hmsAppointmentHistory") || "[]");
        history.unshift({ department, doctor, date, time, savedAt: new Date().toLocaleString("tr-TR") });
        localStorage.setItem("hmsAppointmentHistory", JSON.stringify(history.slice(0, 5)));
    }

    function renderAppointmentHistory() {
        const container = document.getElementById("appointmentHistory");
        if (!container) {
            return;
        }

        const history = JSON.parse(localStorage.getItem("hmsAppointmentHistory") || "[]");
        if (!history.length) {
            container.innerHTML = '<div class="hms-history-item">Bu cihazda kayıtlı randevu geçmişi yok.</div>';
            return;
        }

        container.innerHTML = history.map((item) => `
            <div class="hms-history-item">
                <strong>${item.department}</strong><br>
                ${item.doctor}<br>
                ${item.date} ${item.time}<br>
                <small>${item.savedAt}</small>
            </div>
        `).join("");
    }

    document.addEventListener("DOMContentLoaded", () => {
        setupHmsMenu();
        setupHmsForms();
        setupPatientMode();
        setupDoctorFilter();
        setupAppointmentPicker();
        renderAppointmentHistory();
    });
})();
