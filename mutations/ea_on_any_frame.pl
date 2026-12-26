# Draw the panel on every page of that layout, an activity's frame included.
s/\(str_starts_with\(\$page->pagetype, self::PAGES\) \|\| /(true || /;
