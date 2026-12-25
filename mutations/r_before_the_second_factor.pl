# Act on the password alone.
s/return access::is_own_device\(\)\s*&& \(.*?\);\n/return access::is_own_device();\n/s;
