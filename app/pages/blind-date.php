<?php
// Blind Date with a Book: the shopper picks a genre, a language and a favourite colour, the book and the little extras are our surprise.
$book = q('SELECT ' . PRODUCT_COLS . " FROM products p WHERE p.slug = 'blind-date-book' AND p.active = 1")->fetch() ?: not_found();

view('blind-date', [
    'title' => 'Blind Date with a Book',
    'description' => 'A mystery book from Alora: choose your genre, English or Afrikaans, and your favourite colour, and we wrap a surprise pre-loved read for you with little treats.',
    'waAbout' => 'the Blind Date with a Book',
    'book' => $book,
]);
