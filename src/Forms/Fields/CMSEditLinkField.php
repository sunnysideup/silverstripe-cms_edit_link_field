<?php

namespace Sunnysideup\CmsEditLinkField\Forms\Fields;

use SilverStripe\Core\Convert;
use SilverStripe\Forms\HTMLReadonlyField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Group;
use SilverStripe\Security\Member;
use Sunnysideup\CmsEditLinkField\Api\CMSEditLinkAPI;

/**
 * typical usage:
 * CMSEditLinkField::create(
 *      $name = 'MyParent',
 *      $title = 'My Parent',
 *      $linkedObject = $this->MyParent()
 * );.
 */
class CMSEditLinkField extends HTMLReadonlyField
{
    /**
     * what are we linking to?
     *
     * @var DataObject
     */
    protected $linkedObject;

    /**
     * appendix for field name.
     *
     * @var string
     */
    protected $nameAppendix = '_CMSEditLink';

    /**
     * @param string          $name             e.g. MyLinkedObjectID
     * @param string          $title            e.g. My Fancy Title
     * @param null|DataObject $linkedObject     e.g. MyLinkedObject
     * @param string          $methodOrVariable (OPTIONAL) - e.g. MyFullTitle
     */
    public function __construct(string $name, string $title, $linkedObject, ?string $methodOrVariable = 'getTitle')
    {
        $name .= $this->nameAppendix;
        $content = _t('CMSEditLinkField.NONE', '(none)');
        if ($linkedObject && $linkedObject->exists()) {
            $link = $this->findLink($linkedObject);
            if ($link) {
                $description = $this->findLabelDescription($linkedObject, $methodOrVariable);
                $content = '<button class="cms-edit-link btn btn-outline-secondary btn-sm edit"><a href="' . Convert::raw2att($link) . '" target="_blank">' . Convert::raw2xml($description) . '</a></button>';
            }
        }

        // only once: calling the parent constructor a second time (with "(none)") replaced the link.
        parent::__construct($name, $title, $content);
    }

    public function setNameAppendix(string $s)
    {
        $this->nameAppendix = $s;

        return $this;
    }

    protected function findLink($linkedObject): ?string
    {
        $link = null;
        if ($linkedObject->hasMethod('CMSEditLink')) {
            $link = $linkedObject->CMSEditLink();
        } elseif ($linkedObject->hasMethod('getCMSEditLink')) {
            $link = $linkedObject->getCMSEditLink();
        } else {
            $link = CMSEditLinkAPI::find_edit_link_for_object($linkedObject);
        }
        if (! $link) {
            if ($linkedObject instanceof Member) {
                return '/admin/security/users/EditForm/field/users/item/' . $linkedObject->ID;
            }
            if ($linkedObject instanceof Group) {
                return '/admin/security/groups/EditForm/field/groups/item/' . $linkedObject->ID;
            }
            if ($linkedObject->hasMethod('Link')) {
                return $linkedObject->Link();
            }
        }

        return $link;
    }

    protected function findLabelDescription($linkedObject, string $methodOrVariable): ?string
    {
        $description = null;
        if ($linkedObject->hasMethod($methodOrVariable)) {
            $description = (string) $linkedObject->{$methodOrVariable}();
        } elseif (isset($linkedObject->{$methodOrVariable})) {
            $description = (string) $linkedObject->{$methodOrVariable};
        } else {
            $description = 'ERROR!';
            user_error($methodOrVariable . ' does not exist on ' . $linkedObject . ' (as method or variable)');
        }

        return $description;
    }
}
