# The page of the question may ask whether to keep the options.
s/if \(!\$this->data\['startsover'\] && \(\$isvisitor \|\| device::can_keep\(\)\)\)/if (\$isvisitor || device::can_keep())/;
