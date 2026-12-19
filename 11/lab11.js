const CATEGORIES_URL = "https://dummyjson.com/products/categories";
const ALL_PRODUCTS_URL = "https://dummyjson.com/products?limit=0&select=title,price,rating,thumbnail";
const DEFAULT_MIN_RATING = 4;

const state = {
    sourceLabel: "See All",
    products: [],
    filters: {
        name: "",
        minPrice: null,
        maxPrice: null,
        minRating: DEFAULT_MIN_RATING
    }
};

function getFilteredProducts() {
    const query = state.filters.name.trim().toLowerCase();
    const { minPrice, maxPrice, minRating } = state.filters;

    return state.products.filter((item) => {
        const titleMatch = !query || String(item.title || "").toLowerCase().includes(query);
        const price = Number(item.price);
        const minPriceMatch = minPrice === null || price >= minPrice;
        const maxPriceMatch = maxPrice === null || price <= maxPrice;
        const rating = Number(item.rating);
        const ratingMatch = Number.isNaN(rating) ? false : rating >= minRating;

        return titleMatch && minPriceMatch && maxPriceMatch && ratingMatch;
    });
}

function createFilterPanel() {
    const $panel = $("<div>", { id: "filter-panel" }).addClass("filter-panel");

    const $nameGroup = $("<div>").addClass("filter-group filter-group--name");
    const $nameLabel = $("<label>", {
        for: "filter-name",
        text: "Назва товару"
    });
    const $nameInput = $("<input>", {
        id: "filter-name",
        type: "text",
        placeholder: "Введіть назву...",
        value: state.filters.name
    }).addClass("filter-input");
    $nameGroup.append($nameLabel, $nameInput);

    const $minPriceGroup = $("<div>").addClass("filter-group filter-group--price");
    const $minPriceLabel = $("<label>", {
        for: "filter-min-price",
        text: "Ціна від ($)"
    });
    const $minPriceInput = $("<input>", {
        id: "filter-min-price",
        type: "number",
        min: "0",
        placeholder: "0",
        value: state.filters.minPrice !== null ? state.filters.minPrice : ""
    }).addClass("filter-input");
    $minPriceGroup.append($minPriceLabel, $minPriceInput);

    const $maxPriceGroup = $("<div>").addClass("filter-group filter-group--price");
    const $maxPriceLabel = $("<label>", {
        for: "filter-max-price",
        text: "Ціна до ($)"
    });
    const $maxPriceInput = $("<input>", {
        id: "filter-max-price",
        type: "number",
        min: "0",
        placeholder: "Макс.",
        value: state.filters.maxPrice !== null ? state.filters.maxPrice : ""
    }).addClass("filter-input");
    $maxPriceGroup.append($maxPriceLabel, $maxPriceInput);

    const $ratingGroup = $("<div>").addClass("filter-group filter-group--rating");
    const $ratingValue = $("<span>", {
        id: "filter-rating-value",
        text: Number(state.filters.minRating).toFixed(1)
    }).addClass("filter-rating-value");
    const $ratingLabel = $("<label>", { for: "filter-rating" })
        .append("Рейтинг від: ★ ", $ratingValue);

    const $ratingSlider = $("<input>", {
        id: "filter-rating",
        type: "range",
        min: "0",
        max: "5",
        step: "0.5",
        value: state.filters.minRating
    }).addClass("filter-slider");

    $ratingSlider.on("input", function () {
        $ratingValue.text(Number($(this).val()).toFixed(1));
    });

    $ratingGroup.append($ratingLabel, $ratingSlider);

    const $actionsGroup = $("<div>").addClass("filter-actions");

    const $searchBtn = $("<button>", {
        type: "button",
        text: "Пошук"
    }).addClass("btn btn--primary");

    const $resetBtn = $("<button>", {
        type: "button",
        text: "Скинути"
    }).addClass("btn btn--secondary");

    $searchBtn.on("click", function () {
        const rawMin = $minPriceInput.val().trim();
        const rawMax = $maxPriceInput.val().trim();

        state.filters.name = String($nameInput.val() || "");
        state.filters.minPrice = rawMin === "" ? null : Number(rawMin);
        state.filters.maxPrice = rawMax === "" ? null : Number(rawMax);
        state.filters.minRating = Number($ratingSlider.val());

        renderFilteredCards();
    });

    $resetBtn.on("click", function () {
        state.filters.name = "";
        state.filters.minPrice = null;
        state.filters.maxPrice = null;
        state.filters.minRating = DEFAULT_MIN_RATING;

        $nameInput.val("");
        $minPriceInput.val("");
        $maxPriceInput.val("");
        $ratingSlider.val(DEFAULT_MIN_RATING);
        $ratingValue.text(DEFAULT_MIN_RATING.toFixed(1));

        renderFilteredCards();
    });

    $actionsGroup.append($searchBtn, $resetBtn);

    $panel.append($nameGroup, $minPriceGroup, $maxPriceGroup, $ratingGroup, $actionsGroup);
    return $panel;
}

// Перемальовує лише список карток нижче панелі фільтрів
function renderFilteredCards() {
    const $prodCol = $("#products-column");
    const filtered = getFilteredProducts();

    $prodCol.find("#products-results-section").remove();

    const $section = $("<div>", { id: "products-results-section" }).addClass("products-results");

    const $heading = $("<h2>", {
        text: `${state.sourceLabel} (${filtered.length} з ${state.products.length})`
    }).addClass("section-heading");

    $section.append($heading);

    if (filtered.length === 0) {
        const $empty = $("<p>", {
            text: "За заданими критеріями товарів не знайдено."
        }).addClass("status-message");

        $section.append($empty);
        $prodCol.append($section);
        return;
    }

    $.each(filtered, function (_, item) {
        const $card = $("<div>").addClass("product-card");

        const $img = $("<img>", {
            src: item.thumbnail || "",
            alt: item.title || "Товар"
        }).addClass("product-card__img");

        const $info = $("<div>").addClass("product-card__info");

        const $title = $("<h3>", { text: item.title }).addClass("product-card__title");
        const $price = $("<div>", { text: `Ціна: $${item.price}` }).addClass("product-card__price");
        const $rating = $("<div>", { text: `Рейтинг: ★ ${item.rating}` }).addClass("product-card__rating");

        $info.append($title, $price, $rating);
        $card.append($img, $info);
        $section.append($card);
    });

    $prodCol.append($section);
}

function loadProductsByUrl(url, labelText) {
    const $prodCol = $("#products-column");
    state.sourceLabel = labelText;

    $prodCol.empty().append(
        $("<p>", { text: `Завантаження для «${labelText}»...` }).addClass("status-message")
    );

    $.ajax({
        url: url,
        method: "GET",
        dataType: "json"
    })
        .done(function (data) {
            state.products = Array.isArray(data.products) ? data.products : [];
            $prodCol.empty().append(createFilterPanel());
            renderFilteredCards();
        })
        .fail(function (_, textStatus) {
            $prodCol.empty().append(
                $("<p>", { text: `Не вдалося завантажити товари (${textStatus}).` }).addClass("status-message status-message--error")
            );
        });
}

// Формує перший стовпець із кнопкою See All та категоріями
function renderCategoriesColumn() {
    const $catCol = $("#categories-column");
    $catCol.empty().append(
        $("<p>", { text: "Завантаження категорій..." }).addClass("status-message")
    );

    $.ajax({
        url: CATEGORIES_URL,
        method: "GET",
        dataType: "json"
    })
        .done(function (categories) {
            $catCol.empty();

            const $title = $("<h2>", { text: "Категорії" }).addClass("section-heading");
            $catCol.append($title);

            const setActiveItem = ($item) => {
                $catCol.find(".cat-item").removeClass("active");
                $item.addClass("active");
            };

            // Кнопка See All
            const $seeAllBtn = $("<button>", {
                type: "button",
                text: "See All"
            }).addClass("cat-item");

            $seeAllBtn.on("click", function () {
                setActiveItem($seeAllBtn);
                loadProductsByUrl(ALL_PRODUCTS_URL, "See All");
            });

            $catCol.append($seeAllBtn);

            $.each(categories, function (index, cat) {
                const targetUrl = cat.url;
                const $block = $("<div>", { text: cat.name }).addClass("cat-item");

                $block.on("click", function () {
                    setActiveItem($block);
                    loadProductsByUrl(targetUrl, cat.name);
                });

                $catCol.append($block);

                if (index === 0) {
                setActiveItem($seeAllBtn);
                loadProductsByUrl(ALL_PRODUCTS_URL, "See All");
                }
            });
        })
        .fail(function (_, textStatus) {
            $catCol.empty().append(
                $("<p>", { text: `Помилка завантаження категорій (${textStatus}).` }).addClass("status-message status-message--error")
            );
        });
}

$(function () {
    renderCategoriesColumn();
});