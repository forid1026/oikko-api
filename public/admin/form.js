(function () {
    document.querySelectorAll("label[data-drop]").forEach((drop) => {
        const input = drop.querySelector("input[type=file]");
        const img = drop.querySelector("img");
        input.addEventListener("change", () => {
            const f = input.files[0];
            if (!f) return;
            img.src = URL.createObjectURL(f);
            img.hidden = false;
            drop.classList.add("has");
        });
    });

    const name = document.querySelector("[data-slug-from]");
    const slug = document.querySelector("[data-slug-to]");
    if (name && slug) {
        let touched = !!slug.value;
        slug.addEventListener("input", () => (touched = true));
        name.addEventListener("input", () => {
            if (touched) return;
            slug.value = name.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, "-")
                .replace(/^-+|-+$/g, "");
        });
    }
})();

/* ---------- Rich text editor (TinyMCE) ---------- */
(function () {
    // Rich text fields. Meta, excerpt and address fields stay as plain textareas.
    const IDS = [
        "overview",
        "documents", // Destinations, Company profile
        "service_des", // Services
        "event_des", // Events
        "personal_info", // Team
        "quotation", // Success stories
        "content", // Blog posts
        "description", // Careers
        "short_info", // About page
        "mission_text",
        "vision_text", // Mission & vision
        "message", // Chairman message
        "answer", // FAQ
        "body"
    ];

    // Fields from the shared admin form engine are marked with data-editor.
    const selector = IDS.map((id) => "textarea#" + id).concat("textarea[data-editor]").join(",");
    if (!document.querySelector(selector)) return;

    const UPLOAD_URL = "/admin/editor/upload";
    const CDN =
        "https://cdnjs.cloudflare.com/ajax/libs/tinymce/7.3.0/tinymce.min.js";
    const isDark =
        document.documentElement.matches('[data-theme="dark"], .dark') ||
        document.body.classList.contains("dark");

    function init() {
        tinymce.init({
            selector,
            license_key: "gpl",
            height: 420,
            menubar: false,
            branding: false,
            promotion: false,
            skin: isDark ? "oxide-dark" : "oxide",
            content_css: isDark ? "dark" : "default",
            plugins:
                "lists link image table code fullscreen autoresize wordcount",
            toolbar:
                "undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | removeformat code fullscreen",
            autoresize_bottom_margin: 20,
            min_height: 320,
            relative_urls: false,
            remove_script_host: false,
            image_caption: true,
            automatic_uploads: true,
            images_upload_handler: (blobInfo) =>
                new Promise((resolve, reject) => {
                    const token =
                        document.querySelector("input[name=_token]")?.value ||
                        "";
                    const body = new FormData();
                    body.append("file", blobInfo.blob(), blobInfo.filename());

                    fetch(UPLOAD_URL, {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": token,
                            Accept: "application/json",
                        },
                        body,
                    })
                        .then((res) =>
                            res.ok
                                ? res.json()
                                : Promise.reject("Image upload failed"),
                        )
                        .then((json) => resolve(json.location))
                        .catch((err) =>
                            reject(
                                typeof err === "string"
                                    ? err
                                    : "Image upload failed",
                            ),
                        );
                }),
        });
    }

    const s = document.createElement("script");
    s.src = CDN;
    s.referrerPolicy = "origin";
    s.onload = init;
    document.head.appendChild(s);
})();

/* ---------- Repeaters (list / pairs fields) and gallery fields ---------- */
(function () {
    // Add a row: clones the <template> of the repeater and renumbers __i__ to a free index.
    document.addEventListener("click", (e) => {
        const add = e.target.closest("[data-rep-add]");
        if (add) {
            const rep = add.closest("[data-rep]");
            const tpl = rep.querySelector("template");
            const n = +(rep.dataset.next || rep.querySelectorAll("[data-rep-row]").length);
            rep.dataset.next = n + 1;
            const html = tpl.innerHTML.replace(/__i__/g, n);
            rep.querySelector("[data-rep-rows]").insertAdjacentHTML("beforeend", html);
            const first = rep.querySelector("[data-rep-rows] > [data-rep-row]:last-child input, [data-rep-rows] > [data-rep-row]:last-child textarea");
            first && first.focus();
            return;
        }
        const del = e.target.closest("[data-rep-del]");
        if (del) {
            del.closest("[data-rep-row]").remove();
            return;
        }
        const up = e.target.closest("[data-rep-up]");
        if (up) {
            const row = up.closest("[data-rep-row]");
            row.previousElementSibling && row.parentNode.insertBefore(row, row.previousElementSibling);
            return;
        }
        // Gallery: remove an existing image (its hidden "keep" input goes with it)
        const g = e.target.closest("[data-gal-del]");
        if (g) {
            g.closest("[data-gal-item]").remove();
        }
    });

    // Gallery: preview newly chosen files
    document.querySelectorAll("[data-gal-input]").forEach((input) => {
        input.addEventListener("change", () => {
            const box = input.closest("[data-gal]").querySelector("[data-gal-new]");
            box.innerHTML = "";
            [...input.files].forEach((f) => {
                const img = document.createElement("img");
                img.src = URL.createObjectURL(f);
                img.className = "gal-thumb new";
                box.appendChild(img);
            });
        });
    });

    // Image field: "remove image" checkbox hides the preview
    document.querySelectorAll("[data-img-remove]").forEach((cb) => {
        cb.addEventListener("change", () => {
            const drop = cb.closest(".field").querySelector("label[data-drop]");
            drop && drop.classList.toggle("is-removed", cb.checked);
        });
    });
})();
