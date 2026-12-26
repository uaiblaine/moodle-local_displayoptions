# Believe a value the engine refuses.
s/(\$value !== \$default) && registry::get\(\$id\)->validate\(\$value\)/$1/;
