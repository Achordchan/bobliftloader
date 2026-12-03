<?php
// On the standalone site the news comes from inc/data/news.json, which has no bauma CHINA 2026 story, so the recap
// slide, whose button leads to that story, stays off the home hero.
require __DIR__ . '/../inc/bootstrap.php';
if (bl_find_record(bl_read_data('news'), 'bauma-china-2026')) { echo "SKIP: the standalone news now has the show story\n"; exit(0); }
if (bl_home_recap_slide('2026-12-03 09:00') !== null) { echo "FAIL: the recap slide shows without its story\n"; exit(1); }
echo "home recap slide standalone ok\n";
