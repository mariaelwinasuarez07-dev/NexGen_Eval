const sidebar = document.getElementById("sidebar");
const openSidebar = document.getElementById("openSidebar");
const closeSidebar = document.getElementById("closeSidebar");
const overlay = document.getElementById("overlay");

const categoryToggle = document.getElementById("categoryToggle");
const categoryMenu = document.getElementById("categoryMenu");
const dropdownArrow = document.getElementById("dropdownArrow");

const productModal = document.getElementById("productModal");
const openProductModal = document.getElementById("openProductModal");
const closeProductModal = document.getElementById("closeProductModal");

const editProductModal = document.getElementById("editProductModal");
const closeEditProductModal = document.getElementById("closeEditProductModal");

const stockModal = document.getElementById("stockModal");
const closeStockModal = document.getElementById("closeStockModal");

const categoryModal = document.getElementById("categoryModal");
const openCategoryModal = document.getElementById("openCategoryModal");
const closeCategoryModal = document.getElementById("closeCategoryModal");

const productImageInput = document.getElementById("product_image");
const previewImage = document.getElementById("previewImage");

const editProductImageInput = document.getElementById("edit_product_image");
const editPreviewImage = document.getElementById("editPreviewImage");

const stockMovementType = document.getElementById("stock_movement_type");
const onOrderOwnerFields = document.getElementById("onOrderOwnerFields");
const deductOnOrderWrap = document.getElementById("deductOnOrderWrap");

function openSidebarMenu() {
    if (sidebar) sidebar.classList.add("active");
    if (overlay) overlay.classList.add("show");
    document.body.style.overflow = "hidden";
}

function closeSidebarMenu() {
    if (sidebar) sidebar.classList.remove("active");
    if (overlay) overlay.classList.remove("show");
    document.body.style.overflow = "";
}

window.openSidebarMenu = openSidebarMenu;
window.closeSidebarMenu = closeSidebarMenu;

function openModal(modal) {
    if (modal) {
        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }
}

function closeModal(modal) {
    if (modal) {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }
}

function toggleStockOrderFields() {
    if (!stockMovementType) return;

    const movement = stockMovementType.value;

    if (onOrderOwnerFields) {
        onOrderOwnerFields.style.display = "block";
    }

    if (deductOnOrderWrap) {
        deductOnOrderWrap.style.display = movement === "stock_in" ? "block" : "none";
    }
}

if (openSidebar) openSidebar.addEventListener("click", openSidebarMenu);
if (closeSidebar) closeSidebar.addEventListener("click", closeSidebarMenu);
if (overlay) overlay.addEventListener("click", closeSidebarMenu);

if (openProductModal) openProductModal.addEventListener("click", () => openModal(productModal));
if (closeProductModal) closeProductModal.addEventListener("click", () => closeModal(productModal));
if (openCategoryModal) openCategoryModal.addEventListener("click", () => openModal(categoryModal));
if (closeCategoryModal) closeCategoryModal.addEventListener("click", () => closeModal(categoryModal));
if (closeEditProductModal) closeEditProductModal.addEventListener("click", () => closeModal(editProductModal));
if (closeStockModal) closeStockModal.addEventListener("click", () => closeModal(stockModal));

[productModal, editProductModal, stockModal, categoryModal].forEach((modal) => {
    if (modal) {
        modal.addEventListener("click", (e) => {
            if (e.target === modal) closeModal(modal);
        });
    }
});

if (productImageInput && previewImage) {
    productImageInput.addEventListener("change", function () {
        const file = this.files[0];
        if (file) previewImage.src = URL.createObjectURL(file);
    });
}

if (editProductImageInput && editPreviewImage) {
    editProductImageInput.addEventListener("change", function () {
        const file = this.files[0];
        if (file) editPreviewImage.src = URL.createObjectURL(file);
    });
}

document.querySelectorAll(".edit-btn").forEach((button) => {
    button.addEventListener("click", () => {
        const setValue = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.value = value ?? "";
        };

        setValue("edit_id", button.dataset.id);
        setValue("edit_product_code", button.dataset.code);
        setValue("edit_product_name", button.dataset.name);
        setValue("edit_category_id", button.dataset.category);
        setValue("edit_brand", button.dataset.brand);
        setValue("edit_unit", button.dataset.unit);
        setValue("edit_cost_price", button.dataset.cost);
        setValue("edit_selling_price", button.dataset.selling);
        setValue("edit_stock_quantity", button.dataset.stock);
        setValue("edit_reorder_level", button.dataset.reorder);
        setValue("edit_on_order_level", button.dataset.onorder);
        setValue("edit_expiry_date", button.dataset.expiry);
        setValue("edit_description", button.dataset.description);
        setValue("edit_is_active", button.dataset.active);
        setValue("edit_old_image", button.dataset.image);

        if (editPreviewImage && button.dataset.image) {
            editPreviewImage.src = "/NexGen_Eval/CODE/PHP/" + button.dataset.image;
        }

        openModal(editProductModal);
    });
});

document.querySelectorAll(".stock-btn").forEach((button) => {
    button.addEventListener("click", () => {
        const productId = document.getElementById("stock_product_id");
        const productName = document.getElementById("stock_product_name");
        const currentOnOrder = document.getElementById("stock_current_on_order");
        const onOrderAdd = document.getElementById("on_order_add");
        const deductCheckbox = document.getElementById("deduct_from_on_order");

        if (productId) productId.value = button.dataset.stockId;
        if (productName) productName.value = button.dataset.stockName;
        if (currentOnOrder) currentOnOrder.value = button.dataset.currentOnorder || "0";
        if (onOrderAdd) onOrderAdd.value = "0";
        if (deductCheckbox) deductCheckbox.checked = false;

        toggleStockOrderFields();
        openModal(stockModal);
    });
});

const popupOverlay = document.getElementById("popupOverlay");
const popupBox = document.getElementById("popupBox");

if (popupOverlay && popupBox) {
    setTimeout(() => {
        popupBox.classList.add("popup-hide");
        popupOverlay.classList.add("popup-overlay-hide");
        setTimeout(() => popupOverlay.remove(), 600);
    }, 2200);
}

if (categoryToggle && categoryMenu) {
    categoryToggle.addEventListener("click", () => {
        categoryMenu.classList.toggle("show");
        if (dropdownArrow) {
            dropdownArrow.style.transform = categoryMenu.classList.contains("show")
                ? "rotate(180deg)"
                : "rotate(0deg)";
        }
    });
}

if (stockMovementType) {
    stockMovementType.addEventListener("change", toggleStockOrderFields);
    toggleStockOrderFields();
}