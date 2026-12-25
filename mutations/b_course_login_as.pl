# Let a "Log in as" session confined to a course in.
s/return empty\(\$USER->loginascontext\)\s*\|\| \$USER->loginascontext->is_parent_of\(\\context_system::instance\(\), true\);/return true;/;
