<x-layouts.app title="تذكرة جديدة" :breadcrumbs="[['label' => 'التذاكر', 'url' => route('tickets.index')], ['label' => 'تذكرة جديدة']]">
    <section class="panel">
        <div class="panel-head">
            <h2>تذكرة جديدة</h2>
            <span class="muted">الرقم يتولد تلقائيًا</span>
        </div>

        <form method="POST" action="{{ route('tickets.store') }}" class="form" data-once data-saving-label="جارٍ الحفظ…">
            @csrf

            <div class="field field-wide">
                <label for="title">العنوان</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" maxlength="255" required>
                @error('title')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field field-wide">
                <label for="description">الوصف</label>
                <textarea id="description" name="description" rows="4">{{ old('description') }}</textarea>
                @error('description')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="status">الحالة</label>
                <select id="status" name="status">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $defaults['status']) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="priority">الأولوية</label>
                <select id="priority" name="priority">
                    @foreach ($priorities as $value => $label)
                        <option value="{{ $value }}" @selected(old('priority', $defaults['priority']) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('priority')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="category_id">التصنيف</label>
                <select id="category_id" name="category_id">
                    <option value="">بدون تصنيف</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->translated('name') }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            @if (count($assignees) > 0)
                <div class="field">
                    <label for="assignee_id">المسؤول</label>
                    <select id="assignee_id" name="assignee_id">
                        <option value="">بدون مسؤول</option>
                        @foreach ($assignees as $assignee)
                            <option value="{{ $assignee->id }}" @selected((string) old('assignee_id') === (string) $assignee->id)>{{ $assignee->name }}</option>
                        @endforeach
                    </select>
                    @error('assignee_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <div class="field">
                <label for="due_date">الاستحقاق</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}">
                @error('due_date')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field field-wide">
                <label for="title_en">العنوان بالإنجليزية</label>
                <input id="title_en" type="text" name="title_en" value="{{ old('title_en') }}" maxlength="255" dir="ltr">
                @error('title_en')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field field-wide">
                <label for="description_en">الوصف بالإنجليزية</label>
                <textarea id="description_en" name="description_en" rows="4" dir="ltr">{{ old('description_en') }}</textarea>
                @error('description_en')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-actions">
                <button type="submit">حفظ</button>
                <a href="{{ route('tickets.index') }}" class="link">رجوع إلى القائمة</a>
            </div>
        </form>
    </section>
</x-layouts.app>
