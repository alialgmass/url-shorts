<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Link as LinkIcon, Plus, Pencil, Search, Trash2 } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import LinkController from '@/actions/App/Http/Controllers/LinkController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/links';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Links',
                href: index(),
            },
        ],
    },
});

interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
    path: string;
    per_page: number;
    to: number | null;
    total: number;
}

interface LinksData {
    data: Array<{
        id: number;
        title: string;
        original_url: string;
        short_code: string;
        clicks: number;
        is_active: boolean;
        created_at: string;
    }>;
    meta: PaginationMeta;
}

const page = usePage();

const links = computed<LinksData>(() => {
    const raw = (page.props as Record<string, unknown>).links;

    if (raw && typeof raw === 'object' && 'meta' in raw) {
        return raw as LinksData;
    }

    return {
        data: [],
        meta: {
            current_page: 1,
            from: null,
            last_page: 1,
            links: [],
            path: '',
            per_page: 10,
            to: null,
            total: 0,
        },
    };
});

function shortUrl(shortCode: string): string {
    if (typeof window === 'undefined') {
return `/${shortCode}`;
}

    return `${window.location.origin}/${shortCode}`;
}

function formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

const search = ref((page.props as Record<string, unknown>).search as string | undefined ?? '');

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        index(),
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 300);

watch(search, (val) => {
    debouncedSearch(val);
});

const createOpen = ref(false);
const editOpen = ref(false);
const deleteOpen = ref(false);
const editingLink = ref<{
    id: number;
    title: string;
    original_url: string;
    is_active: boolean;
} | null>(null);
const deletingLink = ref<{
    id: number;
    title: string;
} | null>(null);

const form = reactive({
    title: '',
    original_url: '',
    is_active: true,
});

const errors = reactive<Record<string, string>>({});
const processing = ref(false);

function resetForm() {
    form.title = '';
    form.original_url = '';
    form.is_active = true;
    Object.keys(errors).forEach((key) => delete errors[key]);
}

function openCreate() {
    resetForm();
    createOpen.value = true;
}

function openEdit(link: {
    id: number;
    title: string;
    original_url: string;
    is_active: boolean;
}) {
    form.title = link.title;
    form.original_url = link.original_url;
    form.is_active = link.is_active;
    editingLink.value = link;
    Object.keys(errors).forEach((key) => delete errors[key]);
    editOpen.value = true;
}

function confirmDelete(link: { id: number; title: string }) {
    deletingLink.value = link;
    deleteOpen.value = true;
}

function handleCreate() {
    processing.value = true;
    router.post(LinkController.store.url(), form, {
        onSuccess: () => {
            createOpen.value = false;
            resetForm();
            processing.value = false;
        },
        onError: (errs) => {
            Object.assign(errors, errs);
            processing.value = false;
        },
    });
}

function handleUpdate() {
    if (!editingLink.value) {
return;
}

    processing.value = true;
    router.patch(LinkController.update.url({ link: editingLink.value.id }), form, {
        onSuccess: () => {
            editOpen.value = false;
            editingLink.value = null;
            resetForm();
            processing.value = false;
        },
        onError: (errs) => {
            Object.assign(errors, errs);
            processing.value = false;
        },
    });
}

function handleDelete() {
    if (!deletingLink.value) {
return;
}

    router.delete(LinkController.destroy.url({ link: deletingLink.value.id }), {
        onSuccess: () => {
            deleteOpen.value = false;
            deletingLink.value = null;
        },
    });
}
</script>

<template>
    <Head title="Links" />

    <div class="flex flex-col gap-6">
        <div class="flex items-center justify-between">
            <Heading
                title="Links"
                description="Manage your shortened URLs"
            />

            <Dialog v-model:open="createOpen">
                <DialogTrigger as-child>
                    <Button @click="openCreate">
                        <Plus class="mr-2 h-4 w-4" />
                        Add Link
                    </Button>
                </DialogTrigger>

                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Create Link</DialogTitle>
                    </DialogHeader>

                    <form @submit.prevent="handleCreate" class="space-y-4">
                        <div class="grid gap-2">
                            <Label for="create-title">Title</Label>
                            <Input
                                id="create-title"
                                v-model="form.title"
                                placeholder="My Link"
                                required
                            />
                            <InputError :message="errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="create-url">Original URL</Label>
                            <Input
                                id="create-url"
                                v-model="form.original_url"
                                type="url"
                                placeholder="https://example.com"
                                required
                            />
                            <InputError :message="errors.original_url" />
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox
                                id="create-active"
                                v-model:checked="form.is_active"
                            />
                            <Label for="create-active">Active</Label>
                            <InputError :message="errors.is_active" />
                        </div>

                        <DialogFooter>
                            <Button type="submit" :disabled="processing">
                                Create
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>

        <div class="relative w-full max-w-sm">
            <Search class="text-muted-foreground absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2" />
            <Input
                v-model="search"
                class="pl-9"
                placeholder="Search links..."
            />
        </div>

        <div class="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Title</TableHead>
                        <TableHead>Short URL</TableHead>
                        <TableHead class="text-center">Clicks</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Created</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="link in links.data"
                        :key="link.id"
                    >
                        <TableCell class="font-medium">
                            <div class="flex items-center gap-2">
                                <LinkIcon class="text-muted-foreground h-4 w-4 shrink-0" />
                                <span class="truncate max-w-[200px]">
                                    {{ link.title }}
                                </span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <a
                                :href="shortUrl(link.short_code)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-primary hover:underline font-mono text-sm"
                            >
                                {{ shortUrl(link.short_code) }}
                            </a>
                        </TableCell>
                        <TableCell class="text-center">
                            {{ link.clicks.toLocaleString() }}
                        </TableCell>
                        <TableCell>
                            <Badge
                                :variant="link.is_active ? 'default' : 'secondary'"
                            >
                                {{ link.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-muted-foreground text-sm">
                            {{ formatDate(link.created_at) }}
                        </TableCell>
                        <TableCell class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    @click="
                                        openEdit(link)
                                    "
                                >
                                    <Pencil class="h-4 w-4" />
                                    <span class="sr-only">Edit</span>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    @click="
                                        confirmDelete(link)
                                    "
                                >
                                    <Trash2 class="h-4 w-4" />
                                    <span class="sr-only">Delete</span>
                                </Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="links.data.length === 0">
                        <TableCell
                            colspan="6"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No links found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <div
            v-if="links.meta.last_page > 1"
            class="flex items-center justify-between"
        >
            <p class="text-muted-foreground text-sm">
                Showing
                {{ links.meta.from }}
                to
                {{ links.meta.to }}
                of
                {{ links.meta.total }}
            </p>

            <div class="flex items-center gap-1">
                <template
                    v-for="pageLink in links.meta.links"
                    :key="pageLink.label"
                >
                    <Button
                        v-if="pageLink.url"
                        :variant="pageLink.active ? 'default' : 'outline'"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="pageLink.url"
                            preserve-state
                            preserve-scroll
                        >
                            <span v-html="pageLink.label" />
                        </Link>
                    </Button>
                    <Button
                        v-else
                        variant="outline"
                        size="sm"
                        disabled
                    >
                        <span v-html="pageLink.label" />
                    </Button>
                </template>
            </div>
        </div>
    </div>

    <Dialog v-model:open="editOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Edit Link</DialogTitle>
            </DialogHeader>

            <form @submit.prevent="handleUpdate" class="space-y-4">
                <div class="grid gap-2">
                    <Label for="edit-title">Title</Label>
                    <Input
                        id="edit-title"
                        v-model="form.title"
                        placeholder="My Link"
                        required
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="edit-url">Original URL</Label>
                    <Input
                        id="edit-url"
                        v-model="form.original_url"
                        type="url"
                        placeholder="https://example.com"
                        required
                    />
                    <InputError :message="errors.original_url" />
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox
                        id="edit-active"
                        v-model:checked="form.is_active"
                    />
                    <Label for="edit-active">Active</Label>
                    <InputError :message="errors.is_active" />
                </div>

                <DialogFooter>
                    <Button type="submit" :disabled="processing">
                        Save
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog v-model:open="deleteOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Delete Link</DialogTitle>
            </DialogHeader>

            <p class="text-muted-foreground text-sm">
                Are you sure you want to delete
                <strong>{{ deletingLink?.title }}</strong>? This action
                cannot be undone.
            </p>

            <DialogFooter>
                <Button
                    variant="outline"
                    @click="deleteOpen = false"
                >
                    Cancel
                </Button>
                <Button
                    variant="destructive"
                    @click="handleDelete"
                >
                    Delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
