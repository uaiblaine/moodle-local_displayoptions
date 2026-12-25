# Take every page for the first after a login.
s/\$finished = !empty\(\$SESSION->local_displayoptions_login\);/\$finished = true;/;
