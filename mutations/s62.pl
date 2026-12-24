s/if \(!groups_remove_member_allowed\(\$groupid, \$userid\)\) \{\n(\s+)\$reserved\+\+/if (false) {\n$1\$reserved++/ or die "s62 did not match";
