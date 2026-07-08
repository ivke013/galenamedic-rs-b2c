<?php

namespace PanCode\UserProfile\Contracts;

/**
 * Optional: locale/language list for admin. If not bound, package returns [].
 */
interface LocaleServiceContract
{
    /**
     * Return list of admin-enabled languages (e.g. ['en' => 'English', 'sr' => 'Srpski']).
     *
     * @return array<string, string>
     */
    public function getAdminEnabledLanguages(): array;
}
