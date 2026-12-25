# Ask on every page that has the panel.
s/new device_notices\(\$data, !\$isquiet\)/new device_notices(\$data, true)/;
