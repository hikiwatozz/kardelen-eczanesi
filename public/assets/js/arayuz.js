"use strict";

const modal = document.querySelector("#onay");
const actions = {
    ayir: ["Depoya ayır", "Bu parti aktif stoktan çıkarılacak. Dilediğiniz zaman geri alabilirsiniz."],
    geri: ["Aktif listeye al", "Bu parti güncel son kullanma durumuyla aktif stokta yeniden görünecek."],
    sil: ["Partiyi sil", "Bu kayıt kalıcı olarak silinecek. Bu işlem geri alınamaz."],
};

document.querySelectorAll("[data-action]").forEach(button => {
    button.addEventListener("click", () => {
        const {action, name, batch, id} = button.dataset;
        const [title, description] = actions[action];
        modal.querySelector("#onay-baslik").textContent = title;
        modal.querySelector("#onay-kayit").textContent = name + " · " + batch;
        modal.querySelector("#onay-bilgi").textContent = description;
        modal.querySelector("[name=id]").value = id;
        modal.querySelector("[name=islem]").value = action;
        modal.querySelector("[name=onay]").textContent = title;
        modal.classList.toggle("danger", action === "sil");
        modal.showModal();
    });
});
modal.querySelectorAll(".dismiss").forEach(b => b.addEventListener("click", () => modal.close()));
document.querySelector("[data-dismiss]")?.addEventListener("click", e => e.currentTarget.parentElement.remove());
document.querySelectorAll(".toolbar select").forEach(s => s.addEventListener("change", () => s.form.requestSubmit()));

const menu = document.querySelector("#menu");
if (menu) {
    const opener = document.querySelector("#menu-open");
    const close = document.querySelector("#menu-close");
    const shade = document.querySelector(".shade");
    const mobile = matchMedia("(max-width: 960px)");
    function toggleMenu(open) {
        menu.classList.toggle("open", open);
        menu.inert = mobile.matches && !open;
        shade.hidden = !open;
        document.body.classList.toggle("locked", open);
        document.querySelectorAll("main, .mobile-bar, .skip").forEach(el => el.inert = open);
        opener.setAttribute("aria-expanded", String(open));
        if (open) close.focus();
        else if (mobile.matches && menu.contains(document.activeElement)) opener.focus();
    }
    opener.addEventListener("click", () => toggleMenu(true));
    close.addEventListener("click", () => { toggleMenu(false); opener.focus(); });
    shade.addEventListener("click", () => { toggleMenu(false); opener.focus(); });
    document.addEventListener("keydown", e => {
        if (e.key === "Escape" && menu.classList.contains("open")) {
            toggleMenu(false);
            opener.focus();
        }
    });
    mobile.addEventListener("change", () => toggleMenu(false));
    toggleMenu(false);
}
