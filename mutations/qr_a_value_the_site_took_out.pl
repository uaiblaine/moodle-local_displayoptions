# A box is offered for a value the site does not have.
s/&& registry::get\(\$id\)->validate\(\$value\)\s*&& !self::is_box_on/&& !self::is_box_on/;
