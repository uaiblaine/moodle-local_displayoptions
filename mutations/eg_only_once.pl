# Refuse the place that has the entry when it asks again.
s/\(self::\$pages\[\$page\] \?\? \$place\) === \$place/!isset(self::\$pages[\$page])/;
