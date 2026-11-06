<?php
/**
 * BwPostman component
 *
 * XML parser service – aware trait.
 *
 * @version %%version_number%%
 * @package BwPostman-Admin
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public Licence as published by
 * the Free Software Foundation, either version 3 of the Licence, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public Licence for more details.
 *
 * You should have received a copy of the GNU General Public Licence
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

use RuntimeException;/**
 * Trait for classes that require an XML parser service.
 * Provides default implementation of setXmlParser method.
 *
 * @since 4.4.0
 *@package BwPostman-Admin
 */
trait BwXmlParserServiceAwareTrait
{
    /**
     * * @var BwXmlParserInterface|null
     *
     * * @since 4.4.0
     * */
    private ?BwXmlParserInterface $xmlParser = null;

    /**
     * @inheritDoc
     *
     * @since 4.4.0
     */
    public function setXmlParser(BwXmlParserInterface $xmlParser): void
    {
        $this->xmlParser = $xmlParser;
    }

    /**
     * Get the XML parser service.
     *
     * @return BwXmlParserInterface
     *
     * @since 4.4.0
     * @throws RuntimeException If XML parser service has not been injected.
     */
    public function getXmlParser(): BwXmlParserInterface
    {
        if ($this->xmlParser === null) {
            throw new RuntimeException('XML parser service has not been injected. Ensure the model is created through BwPostmanMVCFactory.');
        }
        return $this->xmlParser;
    }
}
