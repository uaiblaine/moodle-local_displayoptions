# Compare with the built-in default instead of the default of the site.
s/preferences::get\(\$id\) !== preferences::site_default\(\$id\)/preferences::get(\$id) !== registry::get(\$id)->default()/;
