# An answer in the address counts.
s/if \(data_submitted\(\)\)/if (optional_param('sesskey', '', PARAM_RAW) !== '')/;
