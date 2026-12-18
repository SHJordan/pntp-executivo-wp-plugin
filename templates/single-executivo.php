<?php
get_header();
echo WK_PNTPE_Public_Renderer::render_single( (int) get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
get_footer();
