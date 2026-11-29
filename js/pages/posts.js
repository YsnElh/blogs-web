const postsContainer = document.getElementById("all-posts");
const sortBySelect = document.getElementById("sort-by");
const categorySelect = document.getElementById("categorySelect");
const authorSelect = document.getElementById("author-name");
const loadMoreButton = document.getElementById("load-more-button");
const loadingMessage = document.getElementById("loading");
const statusMessage = document.getElementById("not-found");

const postsPerBatch = 12;
let postsCache = [];
let visiblePostCount = 0;

async function fetchPosts() {
  const response = await fetch("./includes/posts/api/all_posts.inc.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
  });

  if (!response.ok) {
    throw new Error(`Posts request failed (${response.status})`);
  }

  const posts = await response.json();
  if (!Array.isArray(posts)) {
    throw new Error("The posts response was not a list.");
  }
  return posts;
}

function getCategories(post) {
  return String(post.category_names || "")
    .split(",")
    .map((category) => category.trim())
    .filter(Boolean);
}

function populateFilters(posts) {
  const selectedCategory = new URLSearchParams(window.location.search).get("categ");
  const categories = new Set();
  const authors = new Set();

  categorySelect.replaceChildren(new Option("All categories", "all"));
  authorSelect.replaceChildren(new Option("All authors", "all"));

  posts.forEach((post) => {
    getCategories(post).forEach((category) => categories.add(category));
    if (post.author_name) authors.add(post.author_name);
  });

  [...categories].sort((a, b) => a.localeCompare(b)).forEach((category) => {
    categorySelect.add(new Option(category, category));
  });
  [...authors].sort((a, b) => a.localeCompare(b)).forEach((author) => {
    authorSelect.add(new Option(author, author));
  });

  if (selectedCategory && categories.has(selectedCategory)) {
    categorySelect.value = selectedCategory;
  }
}

function getFilteredPosts() {
  const selectedCategory = categorySelect.value;
  const selectedAuthor = authorSelect.value;
  let posts = postsCache.filter((post) => {
    const categories = getCategories(post).map((category) => category.toLocaleLowerCase());
    const categoryMatches =
      selectedCategory === "all" ||
      categories.includes(selectedCategory.toLocaleLowerCase());
    const authorMatches =
      selectedAuthor === "all" || post.author_name === selectedAuthor;
    return categoryMatches && authorMatches;
  });

  if (sortBySelect.value === "2") {
    posts = [...posts].reverse();
  } else if (sortBySelect.value === "3") {
    posts = [...posts].sort((a, b) =>
      String(a.title || "").localeCompare(String(b.title || "")),
    );
  }

  return posts;
}

function formatPostDate(value) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  return new Intl.DateTimeFormat(undefined, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }).format(date);
}

function createPostCard(post) {
  const article = document.createElement("article");
  article.className = "post-card";

  const imageLink = document.createElement("a");
  imageLink.className = "post-card__image-link";
  imageLink.href = `/singlepost?id=${encodeURIComponent(post.id)}`;
  imageLink.setAttribute("aria-label", `Read ${post.title || "this post"}`);

  const image = document.createElement("img");
  const imageName = post.post_img || "image-not-available.png";
  image.src = `./post_imgs/${encodeURIComponent(imageName)}`;
  image.alt = post.title ? `Cover image for ${post.title}` : "Post cover image";
  image.loading = "lazy";
  image.decoding = "async";
  imageLink.append(image);

  const content = document.createElement("div");
  content.className = "post-card__content";

  const meta = document.createElement("div");
  meta.className = "post-card__meta";
  const author = document.createElement("span");
  author.textContent = post.author_name ? `By ${post.author_name}` : "Community post";
  const date = document.createElement("time");
  date.textContent = formatPostDate(post.created_at);
  if (post.created_at) date.dateTime = post.created_at;
  meta.append(author, date);

  const titleLink = document.createElement("a");
  titleLink.className = "post-card__title-link";
  titleLink.href = imageLink.href;
  const title = document.createElement("h2");
  title.className = "post-card__title";
  title.textContent = post.title || "Untitled post";
  titleLink.append(title);

  const description = document.createElement("p");
  description.className = "post-card__description";
  description.textContent = post.description || "";

  const footer = document.createElement("div");
  footer.className = "post-card__footer";
  const categories = document.createElement("span");
  categories.className = "post-card__categories";
  categories.textContent = getCategories(post).join(" · ") || "Uncategorized";
  const comments = document.createElement("span");
  comments.className = "post-card__comments";
  comments.textContent = `${Number(post.comments_number) || 0} comments`;
  footer.append(categories, comments);

  content.append(meta, titleLink, description, footer);
  article.append(imageLink, content);
  return article;
}

function renderPosts(reset = false) {
  if (reset) {
    postsContainer.replaceChildren();
    visiblePostCount = 0;
  }

  const posts = getFilteredPosts();
  const nextBatch = posts.slice(visiblePostCount, visiblePostCount + postsPerBatch);
  nextBatch.forEach((post) => postsContainer.append(createPostCard(post)));
  visiblePostCount += nextBatch.length;

  statusMessage.textContent = posts.length
    ? ""
    : "No posts match these filters. Try a different category or author.";
  loadMoreButton.hidden = visiblePostCount >= posts.length;
}

async function initializePostsPage() {
  loadingMessage.hidden = false;
  statusMessage.textContent = "";
  try {
    postsCache = await fetchPosts();
    populateFilters(postsCache);
    renderPosts(true);
  } catch (error) {
    console.error("Could not load posts:", error);
    statusMessage.textContent = "We couldn’t load posts. Please refresh and try again.";
    loadMoreButton.hidden = true;
  } finally {
    loadingMessage.hidden = true;
  }
}

sortBySelect.addEventListener("change", () => renderPosts(true));
categorySelect.addEventListener("change", () => renderPosts(true));
authorSelect.addEventListener("change", () => renderPosts(true));
loadMoreButton.addEventListener("click", () => renderPosts());

initializePostsPage();
