(function () {
    "use strict";

    function showToast(message) {
        let stack = document.getElementById("toast-stack");
        if (!stack) {
            stack = document.createElement("div");
            stack.id = "toast-stack";
            stack.className = "toast-stack";
            stack.setAttribute("aria-live", "polite");
            document.body.appendChild(stack);
        }

        const toast = document.createElement("div");
        toast.className = "toast";
        toast.innerHTML =
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
            "<span></span>";
        toast.querySelector("span").textContent = message;
        stack.appendChild(toast);

        window.setTimeout(function () {
            toast.style.opacity = "0";
            toast.style.transition = "opacity 180ms ease";
            window.setTimeout(function () {
                toast.remove();
            }, 200);
        }, 2100);
    }

    function initCopyButtons() {
        document.addEventListener("click", function (e) {
            const btn = e.target.closest("[data-copy]");
            if (!btn) return;
            const value = btn.getAttribute("data-copy") || "";
            if (!value) return;

            const finish = function () {
                const labelEl = btn.querySelector("[data-copy-label]");
                const prev = labelEl ? labelEl.textContent : btn.textContent;
                btn.classList.add("copied");
                if (labelEl) {
                    labelEl.textContent = "Copied";
                } else {
                    btn.textContent = "Copied";
                }
                showToast("Copied to clipboard");
                window.setTimeout(function () {
                    btn.classList.remove("copied");
                    if (labelEl) {
                        labelEl.textContent = prev;
                    } else {
                        btn.textContent = prev;
                    }
                }, 1300);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(finish).catch(finish);
            } else {
                const ta = document.createElement("textarea");
                ta.value = value;
                ta.style.position = "fixed";
                ta.style.opacity = "0";
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand("copy");
                } catch (_) {
                    // ignore
                }
                ta.remove();
                finish();
            }
        });
    }

    function initPasswordToggles() {
        document.querySelectorAll("[data-toggle-pw]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const targetId = btn.getAttribute("data-toggle-pw");
                const input = document.getElementById(targetId);
                if (!input) return;
                const show = input.type === "password";
                input.type = show ? "text" : "password";
                btn.textContent = show ? "Hide" : "Show";
                btn.setAttribute("aria-pressed", show ? "true" : "false");
            });
        });

        const strengthInput = document.querySelector("[data-pw-strength]");
        if (strengthInput) {
            const wrap = document.getElementById(strengthInput.getAttribute("data-pw-strength"));
            if (wrap) {
                const bars = wrap.querySelectorAll(".pw-bar");
                const label = wrap.querySelector(".pw-label");
                strengthInput.addEventListener("input", function () {
                    const val = strengthInput.value || "";
                    let score = 0;
                    if (val.length >= 8) score++;
                    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
                    if (/[0-9]/.test(val)) score++;
                    if (/[^A-Za-z0-9]/.test(val) || val.length >= 12) score++;

                    const cls = score <= 1 ? "on-weak" : score === 2 ? "on-fair" : score === 3 ? "on-good" : "on-strong";
                    const texts = ["Minimum 8 characters", "Too short / weak", "Fair — meets minimum", "Good", "Strong"];

                    bars.forEach(function (bar, i) {
                        bar.className = "pw-bar" + (val.length > 0 && i < score ? " " + cls : "");
                    });
                    if (label) {
                        label.textContent = val.length === 0 ? texts[0] : (val.length < 8 ? "Minimum 8 characters (" + val.length + "/8)" : texts[score]);
                    }
                });
            }
        }
    }

    function initHexInputs() {
        document.querySelectorAll("[data-hex-input]").forEach(function (input) {
            const counter = document.getElementById(input.getAttribute("data-hex-input"));
            const update = function () {
                const cleaned = (input.value || "").replace(/\s+/g, "").toUpperCase();
                if (input.value !== cleaned && document.activeElement === input) {
                    const pos = input.selectionStart;
                    input.value = cleaned;
                    if (typeof pos === "number") {
                        input.setSelectionRange(pos, pos);
                    }
                }
                if (counter) {
                    const len = cleaned.length;
                    const validHex = /^[A-F0-9]*$/.test(cleaned);
                    if (len === 0) {
                        counter.textContent = "0 / 32";
                        counter.style.color = "";
                    } else if (!validHex) {
                        counter.textContent = "HEX A–F, 0–9 only";
                        counter.style.color = "var(--crimson)";
                    } else if (len === 32) {
                        counter.textContent = "32 / 32 Ready";
                        counter.style.color = "var(--emerald)";
                    } else {
                        counter.textContent = len + " / 32";
                        counter.style.color = "var(--amber)";
                    }
                }
            };
            input.addEventListener("input", update);
            update();
        });

        document.querySelectorAll("[data-paste-target]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const target = document.getElementById(btn.getAttribute("data-paste-target"));
                if (!target || !navigator.clipboard || !navigator.clipboard.readText) {
                    if (target) target.focus();
                    return;
                }
                navigator.clipboard.readText().then(function (txt) {
                    target.value = (txt || "").trim().toUpperCase();
                    target.dispatchEvent(new Event("input", { bubbles: true }));
                    target.focus();
                    showToast("Pasted from clipboard");
                }).catch(function () {
                    target.focus();
                });
            });
        });
    }

    function initFilters() {
        document.querySelectorAll("[data-filter-scope]").forEach(function (scope) {
            const searchInput = scope.querySelector("[data-filter-input]");
            const chips = scope.querySelectorAll("[data-filter-chip]");
            const items = scope.querySelectorAll("[data-filter-item]");
            const emptyMsg = scope.querySelector("[data-filter-empty]");
            let activeStatus = "all";

            function apply() {
                const q = searchInput ? (searchInput.value || "").trim().toLowerCase() : "";
                let visible = 0;

                items.forEach(function (item) {
                    const text = (item.getAttribute("data-filter-text") || item.textContent || "").toLowerCase();
                    const status = (item.getAttribute("data-filter-status") || "all").toLowerCase();
                    const matchText = q === "" || text.indexOf(q) !== -1;
                    const matchStatus = activeStatus === "all" || status === activeStatus;
                    const show = matchText && matchStatus;
                    item.style.display = show ? "" : "none";
                    if (show) visible++;
                });

                if (emptyMsg) {
                    emptyMsg.style.display = visible === 0 && items.length > 0 ? "" : "none";
                }
            }

            if (searchInput) {
                searchInput.addEventListener("input", apply);
            }

            chips.forEach(function (chip) {
                chip.addEventListener("click", function () {
                    chips.forEach(function (c) { c.classList.remove("active"); });
                    chip.classList.add("active");
                    activeStatus = (chip.getAttribute("data-filter-chip") || "all").toLowerCase();
                    apply();
                });
            });
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "/" && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const tag = (document.activeElement && document.activeElement.tagName || "").toLowerCase();
                if (tag === "input" || tag === "textarea" || tag === "select") return;
                const search = document.querySelector("[data-shortcut-search]");
                if (search) {
                    e.preventDefault();
                    search.focus();
                }
            }
        });
    }

    function initNavToggle() {
        const toggle = document.querySelector("[data-nav-toggle]");
        const dock = document.querySelector("[data-nav-dock]");
        if (!toggle || !dock) return;

        toggle.addEventListener("click", function () {
            const open = dock.classList.toggle("open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }

    function initGeneratorHelpers() {
        const productSelect = document.getElementById("product_id");
        const qtyInput = document.getElementById("quantity");
        const summaryEl = document.getElementById("batch-preview-summary");

        document.querySelectorAll("[data-qty-preset]").forEach(function (chip) {
            chip.addEventListener("click", function () {
                if (!qtyInput) return;
                qtyInput.value = chip.getAttribute("data-qty-preset") || "";
                document.querySelectorAll("[data-qty-preset]").forEach(function (c) {
                    c.classList.remove("active");
                });
                chip.classList.add("active");
                qtyInput.dispatchEvent(new Event("input", { bubbles: true }));
            });
        });

        if (productSelect && qtyInput && summaryEl) {
            const updateSummary = function () {
                const opt = productSelect.options[productSelect.selectedIndex];
                const pts = opt ? parseInt(opt.getAttribute("data-points") || "0", 10) : 0;
                const qty = parseInt(qtyInput.value || "0", 10);
                if (pts > 0 && qty > 0) {
                    summaryEl.textContent = qty.toLocaleString() + " codes × " + pts.toLocaleString() + " pts = " + (qty * pts).toLocaleString() + " total points";
                } else if (pts > 0) {
                    summaryEl.textContent = "Selected product awards " + pts.toLocaleString() + " points per box";
                } else {
                    summaryEl.textContent = "Select a product and quantity to preview batch total";
                }
            };
            productSelect.addEventListener("change", updateSummary);
            qtyInput.addEventListener("input", updateSummary);
            updateSummary();
        }
    }

    function initRewardPreview() {
        const nameIn = document.getElementById("name");
        const descIn = document.getElementById("description");
        const ptsIn = document.getElementById("points_required");
        const discIn = document.getElementById("discount_amount");

        const nameOut = document.querySelector("[data-preview='name']");
        const descOut = document.querySelector("[data-preview='description']");
        const ptsOut = document.querySelector("[data-preview='points']");
        const discOut = document.querySelector("[data-preview='discount']");

        if (!nameOut || !ptsOut || !discOut) return;

        function sync() {
            nameOut.textContent = (nameIn && nameIn.value.trim()) ? nameIn.value.trim() : "Reward Title";
            if (descOut) {
                descOut.textContent = (descIn && descIn.value.trim()) ? descIn.value.trim() : "Reward description appears here.";
            }
            const p = ptsIn && parseInt(ptsIn.value, 10) > 0 ? parseInt(ptsIn.value, 10) : 0;
            ptsOut.textContent = (p > 0 ? p.toLocaleString() : "0") + " pts";
            const d = discIn && parseFloat(discIn.value) > 0 ? parseFloat(discIn.value).toFixed(2) : "0.00";
            discOut.textContent = d;
        }

        [nameIn, descIn, ptsIn, discIn].forEach(function (el) {
            if (el) el.addEventListener("input", sync);
        });
        sync();
    }

    document.addEventListener("DOMContentLoaded", function () {
        initCopyButtons();
        initPasswordToggles();
        initHexInputs();
        initFilters();
        initNavToggle();
        initGeneratorHelpers();
        initRewardPreview();
    });
})();
