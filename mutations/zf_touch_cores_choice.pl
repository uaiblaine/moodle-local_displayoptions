# Take core's cookie for Light and Dark for the engine's, always.
s/return isset\(\$choice\['colour'\]\) \|\| .*?;/return true;/;
