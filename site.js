function link(text, href) {
  const a = document.createElement("a");
  a.textContent = text;
  a.href = href;
  return a;
}

function renderProduct(product, featured) {
  const card = document.createElement("article");
  card.className = "product-card";
  const art = link("", product.url);
  art.className = "product-art";
  art.setAttribute("aria-label", `View ${product.name}`);
  if (product.image) {
    const img = document.createElement("img");
    img.className = "product-photo";
    img.src = product.image;
    img.alt = product.name;
    img.loading = "lazy";
    art.append(img);
  }
  const info = document.createElement("div");
  info.className = "product-info";
  const copy = document.createElement("div");
  const series = document.createElement("p");
  series.className = "product-type";
  series.textContent = product.series;
  const title = document.createElement(featured ? "h3" : "h2");
  title.textContent = product.name;
  const price = document.createElement("p");
  price.className = "product-description";
  price.textContent = product.price_text;
  copy.append(series, title, price);
  if (!featured) {
    const description = document.createElement("p");
    description.className = "product-description";
    description.textContent = product.description;
    copy.append(description);
  }
  const arrow = link("↗", product.url);
  arrow.className = "arrow-link";
  arrow.setAttribute("aria-label", `View ${product.name}`);
  if (product.checkout_url) {
    const buy = link("Buy now", product.checkout_url);
    buy.className = "btn";
    copy.append(buy);
  }
  info.append(copy, arrow);
  card.append(art, info);
  return card;
}

function renderCustomizeCard() {
  const card = document.createElement("article");
  card.className = "product-card";
  const info = document.createElement("div");
  info.className = "product-info";
  const copy = document.createElement("div");
  const type = document.createElement("p");
  type.className = "product-type";
  type.textContent = "Custom build";
  const title = document.createElement("h2");
  title.textContent = "Customize your knife";
  const description = document.createElement("p");
  description.className = "product-description";
  description.textContent = "Choose your own colors and options, then request your build.";
  copy.append(type, title, description);
  const arrow = link("↗", "customize.php");
  arrow.className = "arrow-link";
  arrow.setAttribute("aria-label", "Customize your knife");
  info.append(copy, arrow);
  card.append(info);
  return card;
}

async function loadSite() {
  const response = await fetch("site-data.php", { cache: "no-store" });
  if (!response.ok) throw new Error("Site data could not be loaded.");
  const data = await response.json();
  const nav = document.querySelector("#site-nav");
  nav.replaceChildren(link("Home", "index.html"), link("All Products", "all-products.html"));
  let honeyLinked = false;
  data.products.forEach((product) => {
    if (product.id.startsWith("carbon-honey-")) {
      if (!honeyLinked) nav.append(link("Carbon Honey", "carbon-honey.html"));
      honeyLinked = true;
    } else nav.append(link(product.name, product.url));
  });
  data.pages.forEach((page) => nav.append(link(page.title, `page.php?id=${encodeURIComponent(page.id)}`)));
  nav.append(link("Customize", "customize.php"), link("Contact", "contact.html"));
  const current = new URL(location.href);
  nav.querySelectorAll("a").forEach((a) => {
    const target = new URL(a.href);
    if (target.pathname === current.pathname && target.search === current.search) a.classList.add("active");
  });

  document.querySelectorAll("[data-product-grid]").forEach((grid) => {
    const featured = grid.dataset.productGrid === "featured";
    const honey = grid.dataset.productGrid === "carbon-honey";
    const products = featured ? data.products.slice(0, 2) : honey ? data.products.filter((p) => p.id.startsWith("carbon-honey-")) : data.products;
    grid.replaceChildren(...products.map((product) => renderProduct(product, featured)));
    if (!products.length) grid.textContent = "No products are currently available.";
    if (!featured && !honey) grid.append(renderCustomizeCard());
  });

  const detail = document.querySelector("[data-product-id]");
  if (detail) {
    const product = data.products.find((item) => item.id === detail.dataset.productId);
    if (!product) {
      document.querySelector("#product-status").textContent = "This product is no longer available.";
      return;
    }
    document.title = `${product.name} | Bali Customs`;
    detail.querySelector("[data-name]").textContent = product.name;
    detail.querySelector("[data-series]").textContent = product.series;
    detail.querySelector("[data-description]").textContent = product.description;
    detail.querySelector("[data-price]").textContent = product.price_text;
    const image = detail.querySelector("[data-image]");
    image.hidden = !product.image;
    if (product.image) image.src = product.image;
    image.alt = product.name;
    const contact = detail.querySelector("[data-contact]");
    contact.textContent = `Contact about ${product.name} →`;
    if (product.checkout_url) {
      const buy = link("Buy now", product.checkout_url);
      buy.className = "btn";
      contact.before(buy, " ");
    }
    detail.hidden = false;
    document.querySelector("#product-status").remove();
  }
}

loadSite().catch((error) => {
  console.error(error);
  document.querySelectorAll("[data-product-grid]").forEach((grid) => {
    grid.textContent = "Products are temporarily unavailable.";
  });
  const status = document.querySelector("#product-status");
  if (status) status.textContent = "This product is temporarily unavailable.";
  const nav = document.querySelector("#site-nav");
  nav.replaceChildren(link("Home", "index.html"), link("All Products", "all-products.html"), link("Customize", "customize.php"), link("Contact", "contact.html"));
  const message = document.createElement("span");
  message.textContent = "Additional navigation is unavailable.";
  nav.append(message);
});
