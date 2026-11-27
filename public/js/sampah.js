document.addEventListener("DOMContentLoaded", function () {
    const addToCartButtons = document.querySelectorAll(".add-to-cart");
    const filterTags = document.querySelectorAll(".filter-tag");
    const categoryGroups = document.querySelectorAll(".category-group");
    const searchInput = document.getElementById("cari-sampah");
    const searchClear = document.getElementById("cari-sampah-clear");
    const emptyState = document.getElementById("pencarian-kosong");

    const popupInfo = document.getElementById("popup-apaitu");
    const popupBackdrop = document.getElementById("popup-apaitu-latar");
    const popupNama = document.getElementById("popup-apaitu-nama");
    const popupKategori = document.getElementById("popup-apaitu-kat");
    const popupIsi = document.getElementById("popup-apaitu-isi");
    const popupDetail = document.getElementById("popup-apaitu-detail");
    const popupTutup = document.getElementById("popup-apaitu-tutup");

    const cartItems = [];
    let totalWeight = 0;
    let totalPrice = 0;
    let itemTypes = 0;
    let activeFilter = "all";

    addToCartButtons.forEach((button) => {
        button.addEventListener("click", function () {
            const itemId = this.dataset.id;
            const itemName = this.dataset.name;
            const itemPrice = parseFloat(this.dataset.price);
            const itemImage = this.dataset.image;
            const itemWeight = 1; // Default weight to 1 kg

            // Add item to cart
            const cartItem = cartItems.find((item) => item.id === itemId);
            if (cartItem) {
                cartItem.weight += itemWeight;
            } else {
                cartItems.push({
                    id: itemId,
                    name: itemName,
                    price: itemPrice,
                    image: itemImage,
                    weight: itemWeight,
                });
                itemTypes++;
            }

            totalWeight += itemWeight;
            totalPrice += itemPrice;

            updateCart();
        });
    });

    function applyCatalogFilter() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : "";

        if (searchClear) {
            searchClear.style.display = query.length > 0 ? "block" : "none";
        }

        let totalVisible = 0;

        categoryGroups.forEach((group) => {
            const groupCat = group.dataset.category || "";
            const categoryMatches = activeFilter === "all" || groupCat === activeFilter;
            const cards = group.querySelectorAll(".item-card");
            let visibleInGroup = 0;

            cards.forEach((card) => {
                const haystack = card.dataset.cari || "";
                const searchMatches = !query || haystack.indexOf(query) !== -1;
                const isVisible = categoryMatches && searchMatches;

                card.style.display = isVisible ? "" : "none";
                if (isVisible) {
                    visibleInGroup++;
                    totalVisible++;
                }
            });

            group.style.setProperty("display", visibleInGroup > 0 ? "block" : "none", "important");
        });

        if (emptyState) {
            emptyState.style.display = totalVisible === 0 && categoryGroups.length > 0 ? "block" : "none";
        }
    }

    filterTags.forEach((tag) => {
        tag.addEventListener("click", function () {
            activeFilter = this.dataset.filter || "all";

            filterTags.forEach((t) => t.classList.remove("active"));
            this.classList.add("active");

            applyCatalogFilter();
        });
    });

    if (searchInput) {
        searchInput.addEventListener("input", applyCatalogFilter);
    }

    if (searchClear && searchInput) {
        searchClear.addEventListener("click", function () {
            searchInput.value = "";
            applyCatalogFilter();
            searchInput.focus();
        });
    }

    function openInfoPopup(button) {
        if (!popupInfo || !popupBackdrop) return;

        const nama = button.dataset.nama || "";
        const desk = (button.dataset.desk || "").trim();
        const kat = (button.dataset.kategori || "").trim();
        const detailUrl = button.dataset.detailUrl || "#";

        if (popupNama) popupNama.textContent = nama;
        if (popupIsi) popupIsi.textContent = desk || "Belum ada penjelasan untuk jenis sampah ini.";

        if (popupKategori) {
            if (kat) {
                popupKategori.textContent = kat;
                popupKategori.style.display = "inline-block";
            } else {
                popupKategori.style.display = "none";
            }
        }

        if (popupDetail) {
            popupDetail.href = detailUrl;
        }

        popupInfo.scrollTop = 0;
        popupBackdrop.style.display = "block";
        popupInfo.style.display = "block";
    }

    function closeInfoPopup() {
        if (popupInfo) popupInfo.style.display = "none";
        if (popupBackdrop) popupBackdrop.style.display = "none";
    }

    document.addEventListener("click", function (e) {
        const infoBtn = e.target.closest ? e.target.closest(".info-sampah") : null;
        if (infoBtn) {
            e.preventDefault();
            e.stopPropagation();
            openInfoPopup(infoBtn);
            return;
        }
        if (e.target === popupBackdrop || (e.target.closest && e.target.closest("#popup-apaitu-tutup"))) {
            closeInfoPopup();
        }
    });

    if (popupTutup) {
        popupTutup.addEventListener("click", closeInfoPopup);
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            closeInfoPopup();
        }
    });

    function updateCart() {
        const cartElement = document.getElementById("cart");
        // const cartItemsElement = document.getElementById("cart-items");
        const cartWeightElement = document.getElementById("cart-weight");
        const cartTotalElement = document.getElementById("cart-total");
        const cartItemsInput = document.getElementById("cart-items-input");
        const totalWeightInput = document.getElementById("total-weight-input");
        const totalPriceInput = document.getElementById("total-price-input");

        // cartItemsElement.innerHTML = "";

        cartWeightElement.textContent = `Jual · ${totalWeight} kg | ${itemTypes} jenis`;
        cartTotalElement.textContent = `Rp. ${totalPrice}`;

        cartItemsInput.value = JSON.stringify(cartItems);
        totalWeightInput.value = totalWeight;
        totalPriceInput.value = totalPrice;

        cartElement.classList.remove("d-none");
        cartElement.classList.add(
            "d-flex",
            "justify-content-between",
            "align-items-center"
        );
    }
});
