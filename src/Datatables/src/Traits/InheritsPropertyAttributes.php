<?php

namespace Redot\Datatables\Traits;

use Livewire\Features\SupportAttributes\Attribute;
use Livewire\Features\SupportAttributes\AttributeCollection;
use Livewire\Features\SupportAttributes\AttributeLevel;
use ReflectionAttribute;
use ReflectionObject;
use ReflectionProperty;

trait InheritsPropertyAttributes
{
    /**
     * Get the component's attributes, adding the parent's attributes to properties a child class redeclares.
     */
    public function getAttributes()
    {
        if (isset($this->attributes)) {
            return $this->attributes;
        }

        $attributes = AttributeCollection::fromComponent($this);

        foreach ((new ReflectionObject($this))->getProperties() as $property) {
            foreach ($this->inheritedAttributes($property) as $attribute) {
                $name = $property->getName();
                $attribute->__boot($this, AttributeLevel::PROPERTY, $name, $name);

                $attributes->push($attribute);
            }
        }

        return $this->attributes = $attributes;
    }

    /**
     * Get the attributes the property's parent declarations have and its own declaration doesn't.
     *
     * @return array<int, Attribute>
     */
    protected function inheritedAttributes(ReflectionProperty $property): array
    {
        $name = $property->getName();
        $seen = $this->attributeNames($property);
        $inherited = [];

        $parent = $property->getDeclaringClass()->getParentClass();

        while ($parent && $parent->hasProperty($name)) {
            $declaration = $parent->getProperty($name);

            foreach ($declaration->getAttributes(Attribute::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                if (in_array($attribute->getName(), $seen)) {
                    continue;
                }

                $seen[] = $attribute->getName();
                $inherited[] = $attribute->newInstance();
            }

            $parent = $declaration->getDeclaringClass()->getParentClass();
        }

        return $inherited;
    }

    /**
     * Get the class names of the attributes on the property's own declaration.
     *
     * @return array<int, string>
     */
    protected function attributeNames(ReflectionProperty $property): array
    {
        $names = [];

        foreach ($property->getAttributes() as $attribute) {
            $names[] = $attribute->getName();
        }

        return $names;
    }
}
