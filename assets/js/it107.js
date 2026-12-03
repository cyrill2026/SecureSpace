
"use strict";

document.addEventListener("DOMContentLoaded", () => {

    // ========================================
    // 1. AUTOMATIC AGE CALCULATION
    // ========================================

    const age = document.querySelector("#calculated-age");
    const birth = document.querySelector("#birthdate");

    birth?.addEventListener("change", () => {
        if (!age || !birth.value) return;

        const d = new Date(birth.value + "T00:00:00");
        const n = new Date();

        let years = n.getFullYear() - d.getFullYear();

        if (
            n.getMonth() < d.getMonth() ||
            (
                n.getMonth() === d.getMonth() &&
                n.getDate() < d.getDate()
            )
        ) {
            years--;
        }

        age.value = Number.isFinite(years)
            ? String(years)
            : "";
    });


    // ========================================
    // 2. USERNAME AVAILABILITY CHECK
    // ========================================

    const name = document.querySelector("#username");
    const msg = document.querySelector("#error-username");

    let seq = 0;
    let checkTimer = 0;

    name?.addEventListener("input", () => {
        const now = ++seq;
        if (!msg) return;
        clearTimeout(checkTimer);
        const v = name.value.trim();
        if (!/^[A-Za-z0-9._-]{3,32}$/.test(v)) {
            msg.textContent = "Use 3–32 letters, digits, dots, dashes or underscores.";
            return;
        }
        msg.textContent = "Checking availability…";
        checkTimer = setTimeout(async () => {
            try {
                const response = await fetch(
                    "index.php?page=username_available&username=" + encodeURIComponent(v),
                    { cache: "no-store" }
                );
                if (!response.ok) throw new Error("Username check unavailable");
                const data = await response.json();
                if (now === seq) msg.textContent = data.message;
            } catch {
                if (now === seq) msg.textContent = "Availability check unavailable. You can still submit the form.";
            }
        }, 350);
    });


    // ========================================
    // 3. FORGOT PASSWORD LINK
    // ========================================

    const forgot = document.querySelector("#forgot-help");

    if (forgot) {
        forgot.hidden = false;
        forgot.style.display = "block";
    }


    // ========================================
    // 4. PASSWORD STRENGTH INDICATOR
    // ========================================

    const input = document.querySelector("[data-strength]");

    input?.addEventListener("input", () => {
        const v = input.value;

        const strong =
            v.length >= 10 &&
            /[A-Z]/.test(v) &&
            /[a-z]/.test(v) &&
            /\d/.test(v) &&
            /[^A-Za-z0-9]/.test(v);

        const level = strong
            ? "Strong"
            : v.length >= 8
                ? "Medium"
                : "Weak";

        const out = document.querySelector(
            "[data-strength-output]"
        );

        if (out) {
            out.textContent = "Strength: " + level;
        }
    });


    // ========================================
    // 5. SECURITY MONITORING DASHBOARD
    // ========================================

    const monitor = document.querySelector(
        "#security-monitor-data"
    );

    if (!monitor) return;

    // Escape untrusted content before inserting HTML.
    const escape = x => String(x ?? "").replace(
        /[&<>"']/g,
        c => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        }[c])
    );


    // ========================================
    // 6. MONITORING TABLE GENERATOR
    // ========================================

    function table(data, cols) {
        return (
            '<div class="monitor-table-scroll">' +
            "<table><thead><tr>" +

            cols.map(k =>
                "<th>" + escape(k) + "</th>"
            ).join("") +

            "</tr></thead><tbody>" +

            data.map(row =>
                "<tr>" +
                cols.map(k =>
                    "<td>" + escape(row[k]) + "</td>"
                ).join("") +
                "</tr>"
            ).join("") +

            "</tbody></table></div>"
        );
    }


    // ========================================
    // 7. LOAD SECURITY MONITORING DATA
    // ========================================

    async function update() {

        try {

            const values = new URLSearchParams({
                page: "security_data"
            });

            const filters = [
                ["monitor-from", "from"],
                ["monitor-to", "to"],
                ["monitor-event", "event"],
                ["monitor-user", "user"],
                ["monitor-ip", "ip"]
            ];

            for (const [id, key] of filters) {
                const v = document.getElementById(id)?.value;

                if (v) {
                    values.set(key, v);
                }
            }

            const response = await fetch(
                "index.php?" + values,
                {
                    cache: "no-store",
                    credentials: "same-origin"
                }
            );

            if (!response.ok) {
                throw new Error("Not authorized");
            }

            const d = await response.json();


            // Dashboard summary
            monitor.innerHTML =
                "<h2>Today’s summary</h2>" +

                '<div class="metrics-grid">' +

                Object.entries(d.count).map(([k, v]) =>
                    '<div class="metric glass">' +
                    "<p>" + escape(k) + "</p>" +
                    "<strong>" + escape(v) + "</strong>" +
                    "</div>"
                ).join("") +

                "</div>" +

                "<h2>Failed logins by hour (24 hours)</h2>" +

                table(d.hour, [
                    "h",
                    "failures"
                ]) +

                "<h2>Top IPs</h2>" +

                table(d.ips, [
                    "ip_address",
                    "failures",
                    "is_blocked"
                ]) +

                "<h2>Monitoring flags</h2>" +

                table(d.flags, [
                    "pattern",
                    "target",
                    "severity",
                    "details",
                    "created_at"
                ]) +

                "<h2>Latest 50 events</h2>" +

                table(d.events, [
                    "event_type",
                    "username_typed",
                    "ip_address",
                    "user_agent",
                    "details",
                    "created_at"
                ]);


            // ========================================
            // 8. FAILED LOGIN BAR CHART
            // ========================================

            const canvas = document.querySelector(
                "#failed-login-chart"
            );

            if (canvas) {

                const c = canvas.getContext("2d");

                if (c) {

                    const w = canvas.width;
                    const h = canvas.height;

                    c.clearRect(0, 0, w, h);

                    const pts = d.hour.slice(-24);

                    const max = Math.max(
                        1,
                        ...pts.map(x => Number(x.failures))
                    );

                    c.fillStyle = "#81c7ff";

                    const bar = Math.max(
                        8,
                        (w - 30) / Math.max(24, pts.length) - 3
                    );

                    pts.forEach((v, i) => {

                        const bh =
                            (h - 35) *
                            Number(v.failures) /
                            max;

                        const x =
                            15 +
                            i *
                            (
                                (w - 30) /
                                Math.max(24, pts.length)
                            );

                        c.fillRect(
                            x,
                            h - 20 - bh,
                            bar,
                            bh
                        );
                    });
                }
            }

        } catch (e) {
            monitor.textContent =
                "Monitoring data unavailable or access denied.";
        }
    }


    // ========================================
    // 9. MONITOR FILTERS AND AUTO REFRESH
    // ========================================

    document.getElementById("monitor-filter")
        ?.addEventListener("click", update);

    update();

    // Refresh monitoring information every 60 seconds.
    setInterval(update, 60000);

});
