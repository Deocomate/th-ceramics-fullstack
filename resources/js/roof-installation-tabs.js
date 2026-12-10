const ACTIVE_CLASSES = ["text-secondary", "border-secondary"];
const INACTIVE_CLASSES = ["text-secondary/50", "border-transparent", "hover:border-secondary/40"];

const showRoof = (root, roof) => {
    root.querySelectorAll("[data-roof-tab]").forEach((tab) => {
        const isActive = tab.dataset.roofTab === roof;
        ACTIVE_CLASSES.forEach((name) => tab.classList.toggle(name, isActive));
        INACTIVE_CLASSES.forEach((name) => tab.classList.toggle(name, !isActive));
        tab.setAttribute("aria-selected", isActive ? "true" : "false");
    });

    root.querySelectorAll("[data-roof-panel]").forEach((panel) => {
        panel.classList.toggle("hidden", panel.dataset.roofPanel !== roof);
    });

    // A guide inside the guide/applications slider changes height.
    window.dispatchEvent(new Event("resize"));
};

const initRoofInstallationTabs = () => {
    document.querySelectorAll("[data-roof-installation]").forEach((root) => {
        if (root.dataset.roofTabsInitialized === "true") {
            return;
        }
        root.dataset.roofTabsInitialized = "true";

        root.querySelectorAll("[data-roof-tab]").forEach((tab) => {
            tab.addEventListener("click", () => showRoof(root, tab.dataset.roofTab));
        });
    });
};

export { initRoofInstallationTabs };
