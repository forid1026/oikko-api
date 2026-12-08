(function () {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    function toast(msg, bad) {
        const box = $("#toasts");
        if (!box) return;
        const t = document.createElement("div");
        t.className = "toast" + (bad ? " bad" : "");
        t.textContent = msg;
        box.appendChild(t);
        setTimeout(() => t.remove(), 2600);
    }

    /* ---------- Search + filter auto submit ---------- */
    const filter = $("#filterForm");
    if (filter) {
        const q = $("input[name=search]", filter);
        let timer;
        q &&
            q.addEventListener("input", () => {
                clearTimeout(timer);
                timer = setTimeout(() => filter.submit(), 450);
            });
        $$("select", filter).forEach((s) =>
            s.addEventListener("change", () => filter.submit()),
        );
        if (q && q.value) {
            q.focus();
            q.setSelectionRange(q.value.length, q.value.length);
        }
    }

    /* ---------- Bulk select ---------- */
    const bulkForm = $("#bulkForm");
    const bar = $("#bulkBar");
    const all = $("#checkAll");
    const rows = () => $$("input.row-check");

    function refresh() {
        const n = rows().filter((c) => c.checked).length;
        if (bar) {
            bar.classList.toggle("show", n > 0);
            $("#bulkCount").textContent = n;
        }
        if (all) {
            all.checked = n > 0 && n === rows().length;
            all.indeterminate = n > 0 && n < rows().length;
        }
    }
    all &&
        all.addEventListener("change", () => {
            rows().forEach((c) => (c.checked = all.checked));
            refresh();
        });
    document.addEventListener("change", (e) => {
        if (e.target.matches("input.row-check")) refresh();
    });
    $("#bulkClear") &&
        $("#bulkClear").addEventListener("click", () => {
            rows().forEach((c) => (c.checked = false));
            refresh();
        });

    const dlg = $("#bulkDlg");
    $$("[data-bulk]").forEach((btn) =>
        btn.addEventListener("click", () => {
            const action = btn.dataset.bulk;
            if (action === "delete" && dlg) {
                $("#bulkDlgMsg").textContent =
                    $("#bulkCount").textContent +
                    " " +
                    (dlg.dataset.label || "item") +
                    "(s) will be removed from your website.";
                dlg.showModal();
                $("#bulkDlgYes").onclick = () => {
                    $("#bulkAction").value = "delete";
                    bulkForm.submit();
                };
                $("#bulkDlgNo").onclick = () => dlg.close();
            } else {
                $("#bulkAction").value = action;
                bulkForm.submit();
            }
        }),
    );

    /* ---------- Drag reorder (only via the grip handle) ---------- */
    const body = $("[data-reorder-url]");
    if (body) {
        let dragging = null;
        $$(".u-grip", body).forEach((g) => {
            g.addEventListener(
                "mousedown",
                () => (g.closest("tr").draggable = true),
            );
            g.addEventListener(
                "touchstart",
                () => (g.closest("tr").draggable = true),
                { passive: true },
            );
        });
        body.addEventListener("dragstart", (e) => {
            const row = e.target.closest("tr");
            if (!row) return;
            dragging = row;
            row.classList.add("is-drag");
            e.dataTransfer.effectAllowed = "move";
            e.dataTransfer.setData("text/plain", row.dataset.id);
        });
        body.addEventListener("dragover", (e) => {
            if (!dragging) return;
            e.preventDefault();
            const over = e.target.closest("tr");
            if (!over || over === dragging) return;
            const r = over.getBoundingClientRect();
            body.insertBefore(
                dragging,
                e.clientY > r.top + r.height / 2 ? over.nextSibling : over,
            );
        });
        body.addEventListener("dragend", async () => {
            if (!dragging) return;
            dragging.classList.remove("is-drag");
            dragging.draggable = false;
            dragging = null;
            const ids = $$("tr[data-id]", body).map((r) => +r.dataset.id);
            const token = $("input[name=_token]", bulkForm).value;
            try {
                const res = await fetch(body.dataset.reorderUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": token,
                    },
                    body: JSON.stringify({ ids }),
                });
                if (!res.ok) throw 0;
                toast("Order saved");
            } catch (e) {
                toast("Could not save the order", true);
            }
        });
    }
})();
