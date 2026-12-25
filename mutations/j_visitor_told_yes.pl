# Tell a visitor that the options were turned off.
s/if \(!isloggedin\(\) \|\| isguestuser\(\) \|\| !self::is_available\(\)\) \{/if (!self::is_available()) {/;
