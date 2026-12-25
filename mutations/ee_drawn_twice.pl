# Draw on a page the engine serves by itself.
s/if \(!self::is_available\(\) \|\| !hook_callbacks::is_suppressed\(\$page\)\)/if (!self::is_available())/;
