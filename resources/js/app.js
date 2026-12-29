import QRCode from "qrcode";
import "./echo";

// angka dashboard menghitung naik
if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
    document.querySelectorAll("[data-count]").forEach((el) => {
        const target = Number(el.dataset.count);
        const start = performance.now();
        const step = (now) => {
            const p = Math.min((now - start) / 800, 1);
            el.textContent = Math.round(target * p);
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
}

// lihat / sembunyikan password
document
    .querySelector("[data-toggle-password]")
    ?.addEventListener("click", (e) => {
        const button = e.currentTarget;
        const input = document.querySelector("#password");
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.querySelector("[data-eye]").classList.toggle("hidden", show);
        button
            .querySelector("[data-eye-off]")
            .classList.toggle("hidden", !show);
        button.setAttribute(
            "aria-label",
            show ? "Sembunyikan password" : "Tampilkan password",
        );
    });

// pencarian otomatis setelah berhenti mengetik
const search = document.querySelector("[data-search]");

if (search) {
    let timer;
    if (search.value) {
        search.focus();
        search.setSelectionRange(search.value.length, search.value.length);
    }
    search.addEventListener("input", () => {
        clearTimeout(timer);
        timer = setTimeout(() => search.form.requestSubmit(), 600);
    });
}

// isi akun demo
document.querySelectorAll("[data-demo]").forEach((button) => {
    button.addEventListener("click", () => {
        document.querySelector("#email").value = button.dataset.demo;
        document.querySelector("#password").value = "password";
    });
});

// status loading saat submit
document.querySelectorAll("form[data-loading]").forEach((form) => {
    form.addEventListener("submit", () => {
        const button = form.querySelector("[type=submit]");
        button.disabled = true;
        button.textContent = "Memproses...";
    });
});

// upload banyak gambar: drag & drop, pratinjau, hapus
const input = document.querySelector("[data-files]");

if (input) {
    const zone = document.querySelector("[data-drop]");
    const preview = document.querySelector("[data-preview]");
    const info = document.querySelector("[data-info]");
    let files = [];

    const sync = () => {
        const data = new DataTransfer();
        files.forEach((file) => data.items.add(file));
        input.files = data.files;

        preview.replaceChildren(
            ...files.map((file, i) => {
                const box = document.createElement("div");
                box.className = "relative";

                const img = document.createElement("img");
                img.src = URL.createObjectURL(file);
                img.onload = () => URL.revokeObjectURL(img.src);
                img.className =
                    "h-28 w-full rounded-lg border border-slate-200 object-cover";

                const remove = document.createElement("button");
                remove.type = "button";
                remove.textContent = "×";
                remove.setAttribute("aria-label", `Hapus ${file.name}`);
                remove.className =
                    "absolute right-1 top-1 h-7 w-7 cursor-pointer rounded-full bg-red-600 font-bold text-white active:scale-90";
                remove.onclick = () => {
                    files.splice(i, 1);
                    sync();
                };

                box.append(img, remove);
                return box;
            }),
        );
    };

    const add = (list) => {
        const valid = [...list].filter(
            (f) => f.type.startsWith("image/") && f.size <= 2 * 1024 * 1024,
        );
        const rejected =
            list.length -
            valid.length +
            Math.max(0, files.length + valid.length - 5);
        files = [...files, ...valid].slice(0, 5);
        info.textContent = rejected
            ? `${rejected} file ditolak (hanya gambar, maks 2 MB, maks 5 file).`
            : "";
        sync();
    };

    input.addEventListener("change", () => add(input.files));
    ["dragover", "drop"].forEach((type) =>
        zone.addEventListener(type, (e) => e.preventDefault()),
    );
    zone.addEventListener("drop", (e) => add(e.dataTransfer.files));
}

// QR code aset dan cetak label
const qr = document.querySelector("[data-qr]");
if (qr) QRCode.toCanvas(qr, qr.dataset.qr, { width: 220, margin: 1 });

document
    .querySelector("[data-print]")
    ?.addEventListener("click", () => window.print());

// saran kategori otomatis
const category = document.querySelector("[data-classify]");

if (category) {
    const form = category.form;
    const hint = document.querySelector("[data-suggestion]");
    let timer;
    let chosen = false; // pilihan manual tidak boleh ditimpa

    category.addEventListener("change", () => {
        chosen = true;
        hint.textContent = "";
    });

    const ask = async () => {
        const text =
            `${form.elements.title.value} ${form.elements.description.value}`.trim();
        if (chosen || text.length < 8) return;

        const response = await fetch(category.dataset.classify, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": form.elements._token.value,
            },
            body: JSON.stringify({ text }),
        });
        if (!response.ok || chosen) return;

        const { suggestion } = await response.json();
        const option =
            suggestion &&
            [...category.options].find(
                (o) => o.textContent.trim() === suggestion.category,
            );
        if (option) category.value = option.value;
        hint.textContent = option
            ? `Disarankan otomatis: ${suggestion.category}`
            : "";
    };

    [form.elements.title, form.elements.description].forEach((field) => {
        field.addEventListener("input", () => {
            clearTimeout(timer);
            timer = setTimeout(ask, 700);
        });
    });
}

// perbarui bagian bertanda data-live tanpa memuat ulang halaman
const reloadLive = async () => {
    const targets = document.querySelectorAll("[data-live]");
    if (!targets.length) return;

    const response = await fetch(location.href, { cache: "no-store" });
    if (!response.ok || response.redirected) return;

    const page = new DOMParser().parseFromString(
        await response.text(),
        "text/html",
    );

    targets.forEach((target) => {
        const fresh = page.querySelector(
            `[data-live="${target.dataset.live}"]`,
        );
        if (fresh) target.innerHTML = fresh.innerHTML;
    });
};

// notifikasi: panel mengambang + cek tiap 15 detik
const bell = document.querySelector("[data-poll]");

if (bell) {
    const badge = bell.querySelector("[data-badge]");
    const panel = document.querySelector("[data-panel]");
    let last = Number(badge.textContent);

    const setCount = (count) => {
        badge.textContent = count;
        badge.classList.toggle("hidden", count === 0);
        last = count;
    };

    const load = async () => {
        const response = await fetch(bell.href, { cache: "no-store" });
        if (response.ok && !response.redirected)
            panel.innerHTML = await response.text();
    };

    const place = () => {
        const icon = bell.getBoundingClientRect();
        const width = panel.offsetWidth;
        const center = icon.left + icon.width / 2;
        const left = Math.max(
            12,
            Math.min(center - width / 2, window.innerWidth - width - 12),
        );

        panel.style.left = `${left}px`;
        panel.style.top = `${icon.bottom + 12}px`;
        panel.style.setProperty("--arrow", `${center - left}px`);
        panel.style.transformOrigin = `${center - left}px -12px`;
    };

    const open = async () => {
        panel.classList.remove("hidden");
        place();
        await load();
    };

    window.addEventListener("resize", () => {
        if (!panel.classList.contains("hidden")) place();
    });

    bell.addEventListener("click", (e) => {
        e.preventDefault();
        panel.classList.contains("hidden")
            ? open()
            : panel.classList.add("hidden");
    });

    // tutup saat klik di luar atau tekan Esc
    document.addEventListener("click", (e) => {
        if (!panel.contains(e.target) && !bell.contains(e.target))
            panel.classList.add("hidden");
    });
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") panel.classList.add("hidden");
    });

    panel.addEventListener("submit", async (e) => {
        e.preventDefault();
        e.stopPropagation();
        const response = await fetch(e.target.action, {
            method: "POST",
            body: new FormData(e.target),
        });
        if (!response.ok) return;
        setCount(0);
        await load();
    });

    const refresh = async () => {
        const response = await fetch(bell.dataset.poll, {
            headers: { Accept: "application/json" },
        });
        if (!response.ok) return;

        const { count, message } = await response.json();

        if (count > last) {
            const toast = document.createElement("button");
            toast.textContent = message;
            toast.className =
                "rise fixed bottom-24 right-4 z-50 max-w-xs cursor-pointer rounded-xl bg-slate-900 p-4 text-left text-sm font-bold text-white shadow-xl md:bottom-4";
            toast.onclick = (e) => {
                e.stopPropagation();
                toast.remove();
                open();
            };
            document.body.append(toast);
            setTimeout(() => toast.remove(), 6000);
            if (!panel.classList.contains("hidden")) load();
        }
        setCount(count);
    };

    window.Echo?.private(`App.Models.User.${bell.dataset.user}`).notification(
        () => {
            console.log("notif masuk, memuat ulang daftar");
            refresh();
            reloadLive();
        },
    );
    setInterval(refresh, 60000); // cadangan jika WebSocket putus
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import "./echo";
