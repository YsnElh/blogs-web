<?php
require_once "./includes/config_session.inc.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Posts</title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="./css/bootstrap.min.css">
    <link href="css/main.css" rel="stylesheet">
    <link href="css/pages/post-list.css?v=20261129-2" rel="stylesheet">
</head>

<body>
    <?php
    include('components/header.php');
    ?>
    <div>
        <main class="tm-main">
            <header class="page-heading">
                <p class="page-eyebrow">Explore the community</p>
                <h1>All posts</h1>
                <p>Browse recent stories and narrow the list by category or author.</p>
            </header>
            <div class="posts-filters" role="group" aria-label="Filter posts">
                <div class="posts-filter-field">
                    <label for="sort-by">Sort by</label>
                    <select class="form-control" name="sort-by" id="sort-by">
                        <option value="1">Last Created</option>
                        <option value="2">First Created</option>
                        <option value="3">Title</option>
                    </select>
                </div>
                <div class="posts-filter-field">
                    <label for="categorySelect">Category</label>
                    <select class="form-control" name="categorySelect" id="categorySelect">
                    </select>
                </div>
                <div class="posts-filter-field">
                    <label for="author-name">Author</label>
                    <select class="form-control" name="author-name" id="author-name">
                    </select>
                </div>
            </div>
            <div id="all-posts"></div>
            <button class="btn btn-outline-info" id="load-more-button" type="button" hidden>Load More</button>
            <div id="loading" role="status" aria-live="polite" hidden>
                <img src="./img/loading.gif" width="120" alt="Loading posts">
                <span>Loading posts...</span>
            </div>
            <div id="not-found" role="status" aria-live="polite"></div>
        </main>
    </div>

    <script src="js/jquery.min.js"></script>
    <script src="js/shared/navigation.js"></script>
    <script src="js/pages/posts.js?v=20261129-2"></script>
</body>

</html>
