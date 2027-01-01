<?php
return [
    // Show the reason written by the administrator on the disabled-account page.
    'show_disable_reason' => true,
    // Allow a disabled user to submit an appeal after verifying their identity.
    'appeal_enabled' => false,
    // Let a disabled user keep replying in the appeal ticket. An administrator reply starts a new round.
    'appeal_user_replies' => true,
    // Maximum user messages per round (the opening message counts). 0 means no limit.
    'appeal_message_limit' => 10,
];
