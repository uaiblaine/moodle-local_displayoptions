# Let the guest and visitors in.
s/if \(!isloggedin\(\) \|\| isguestuser\(\)\) \{\s*return false;\s*\}\s*(return empty\(\$USER->loginascontext\))/$1/;
